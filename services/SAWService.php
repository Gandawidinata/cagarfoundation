<?php
/**
 * Simple Additive Weighting (SAW).
 *
 * Kelas ini murni perhitungan: tidak menyentuh database dan tidak menyimpan
 * hasil apa pun, sehingga dapat diuji secara mandiri.
 *
 *   Benefit : r_ij = x_ij / max_i(x_ij)
 *   Cost    : r_ij = min_i(x_ij) / x_ij
 *   V_i     = SUM_j ( w_j * r_ij )
 *
 * Nilai maksimum/minimum selalu dihitung dari himpunan alternatif yang
 * diberikan. Pembulatan tidak dilakukan pada proses perhitungan.
 */
final class SAWService
{
    public const SCORE_MIN = 1;
    public const SCORE_MAX = 5;
    /** Toleransi pembandingan bilangan pecahan (bukan pembulatan hasil). */
    public const EPSILON = 1e-9;

    public const TIE_BREAKERS = [
        'none'       => 'Tanpa pemecah seri (peringkat sama, urut kode)',
        'C4'         => 'Urgensi kebutuhan barang (C4) lebih tinggi',
        'C1'         => 'Keterbatasan ekonomi (C1) lebih tinggi',
        'C7'         => 'Frekuensi bantuan (C7) lebih rendah',
        'registered' => 'Tanggal pendataan lebih awal',
    ];

    /**
     * @param array<int,array{code:string,scores:array<int,int>,registered_at?:string}> $alternatives  [altId => ...]
     * @param array<int,array{code:string,attribute:string,weight:float}> $criteria                  [criterionId => ...]
     * @param array{quota?:int,tie_breaker?:string} $options
     * @return array{
     *   criteria:array, references:array<int,array{max:int,min:int,reference:int}>,
     *   rows:array<int,array>, order:int[], count:int, weight_total:float
     * }
     */
    public function calculate(array $alternatives, array $criteria, array $options = []): array
    {
        $quota      = max(0, (int) ($options['quota'] ?? 0));
        $tieBreaker = (string) ($options['tie_breaker'] ?? 'none');
        if (!isset(self::TIE_BREAKERS[$tieBreaker])) {
            throw new InvalidArgumentException('Aturan pemecah seri tidak dikenal.');
        }

        $weightTotal = $this->validateCriteria($criteria);
        $this->validateScores($alternatives, $criteria);

        $result = [
            'criteria'     => $criteria,
            'references'   => [],
            'rows'         => [],
            'order'        => [],
            'count'        => count($alternatives),
            'weight_total' => $weightTotal,
        ];
        if ($alternatives === []) {
            return $result;
        }

        // 1. Nilai acuan tiap kriteria dari himpunan alternatif yang dinilai.
        foreach ($criteria as $cid => $criterion) {
            $column = array_map(fn ($alt) => $alt['scores'][$cid], $alternatives);
            $max = max($column);
            $min = min($column);
            $result['references'][$cid] = [
                'max'       => $max,
                'min'       => $min,
                'reference' => $criterion['attribute'] === 'cost' ? $min : $max,
            ];
        }

        // 2. Normalisasi, 3. perkalian bobot, 4. nilai preferensi.
        foreach ($alternatives as $aid => $alt) {
            $normalized = [];
            $weighted   = [];
            $preference = 0.0;
            foreach ($criteria as $cid => $criterion) {
                $x = $alt['scores'][$cid];
                $r = $criterion['attribute'] === 'cost'
                    ? $result['references'][$cid]['min'] / $x
                    : $x / $result['references'][$cid]['max'];
                $normalized[$cid] = $r;
                $weighted[$cid]   = $criterion['weight'] * $r;
                $preference      += $weighted[$cid];
            }
            $result['rows'][$aid] = [
                'id'            => $aid,
                'code'          => $alt['code'],
                'scores'        => $alt['scores'],
                'registered_at' => $alt['registered_at'] ?? '',
                'normalized'    => $normalized,
                'weighted'      => $weighted,
                'preference'    => $preference,
            ];
        }

        // 5. Pemeringkatan.
        $this->rank($result, $tieBreaker, $quota);

        return $result;
    }

    /** Total bobot harus 1,00 dan setiap kriteria harus memiliki atribut yang sah. */
    private function validateCriteria(array $criteria): float
    {
        if ($criteria === []) {
            throw new InvalidArgumentException('Kriteria penilaian belum tersedia.');
        }
        $total = 0.0;
        foreach ($criteria as $criterion) {
            if (!in_array($criterion['attribute'] ?? '', ['benefit', 'cost'], true)) {
                throw new InvalidArgumentException("Atribut kriteria {$criterion['code']} tidak sah.");
            }
            if (!is_numeric($criterion['weight'] ?? null) || $criterion['weight'] <= 0) {
                throw new InvalidArgumentException("Bobot kriteria {$criterion['code']} harus lebih besar dari 0.");
            }
            $total += (float) $criterion['weight'];
        }
        if (abs($total - 1.0) > self::EPSILON) {
            throw new InvalidArgumentException(
                'Total bobot harus 1,00. Total saat ini ' . number_format($total, 4, ',', '.') . '.'
            );
        }
        return $total;
    }

    /** Setiap alternatif wajib memiliki skor bulat 1–5 untuk seluruh kriteria. */
    private function validateScores(array $alternatives, array $criteria): void
    {
        foreach ($alternatives as $alt) {
            foreach ($criteria as $cid => $criterion) {
                if (!array_key_exists($cid, $alt['scores'] ?? [])) {
                    throw new InvalidArgumentException(
                        "Skor {$criterion['code']} untuk {$alt['code']} belum diisi."
                    );
                }
                $score = $alt['scores'][$cid];
                if (!is_int($score) || $score < self::SCORE_MIN || $score > self::SCORE_MAX) {
                    throw new InvalidArgumentException(
                        "Skor {$criterion['code']} untuk {$alt['code']} harus bilangan bulat 1–5."
                    );
                }
            }
        }
    }

    /**
     * Mengurutkan nilai preferensi dari terbesar ke terkecil.
     *
     * - rank     : peringkat kompetisi (1, 2, 2, 4 …); nilai sama mendapat peringkat sama.
     * - position : urutan tampil 1..n setelah aturan pemecah seri diterapkan.
     * - within_quota : tanpa pemecah seri memakai rank (seluruh alternatif seri di batas
     *   kuota ikut direkomendasikan untuk ditinjau pengurus); dengan pemecah seri memakai position.
     */
    private function rank(array &$result, string $tieBreaker, int $quota): void
    {
        $rows = $result['rows'];
        $codeToCriterion = [];
        foreach ($result['criteria'] as $cid => $criterion) {
            $codeToCriterion[$criterion['code']] = $cid;
        }
        $tieCriterion = $codeToCriterion[$tieBreaker] ?? null;
        $tieIsCost = $tieCriterion !== null && $result['criteria'][$tieCriterion]['attribute'] === 'cost';

        $ids = array_keys($rows);
        usort($ids, function ($a, $b) use ($rows, $tieBreaker, $tieCriterion, $tieIsCost) {
            $diff = $rows[$b]['preference'] - $rows[$a]['preference'];
            if (abs($diff) > self::EPSILON) {
                return $diff > 0 ? 1 : -1;
            }
            if ($tieCriterion !== null) {
                $cmp = $tieIsCost
                    ? $rows[$a]['scores'][$tieCriterion] <=> $rows[$b]['scores'][$tieCriterion]
                    : $rows[$b]['scores'][$tieCriterion] <=> $rows[$a]['scores'][$tieCriterion];
                if ($cmp !== 0) {
                    return $cmp;
                }
            } elseif ($tieBreaker === 'registered') {
                $cmp = strcmp($rows[$a]['registered_at'], $rows[$b]['registered_at']);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }
            return strcmp($rows[$a]['code'], $rows[$b]['code']);
        });

        $rank = 0;
        $previous = null;
        $tiedGroups = [];
        foreach ($ids as $index => $id) {
            $position = $index + 1;
            if ($previous === null || abs($rows[$id]['preference'] - $previous) > self::EPSILON) {
                $rank = $position;
            }
            $previous = $rows[$id]['preference'];
            $result['rows'][$id]['rank'] = $rank;
            $result['rows'][$id]['position'] = $position;
            $tiedGroups[$rank][] = $id;
        }
        foreach ($tiedGroups as $group) {
            foreach ($group as $id) {
                $row = &$result['rows'][$id];
                $row['is_tied'] = count($group) > 1;
                $basis = $tieBreaker === 'none' ? $row['rank'] : $row['position'];
                $row['within_quota'] = $quota > 0 && $basis <= $quota;
                unset($row);
            }
        }
        $result['order'] = $ids;
    }
}
