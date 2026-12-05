# Diagram Pemodelan Perangkat Lunak

Sumber diagram ditulis dengan Mermaid (`.mmd`); hasil render tersedia sebagai `.svg` dengan nama yang sama.
Diagram disusun dari kode sumber (rute di `public/index.php`, izin di `middleware/Auth.php`, controller, service, model, dan `database/schema.sql`).

| Berkas | Isi |
|---|---|
| `01-use-case` | Use case diagram tiga aktor (Administrator, Petugas Penilai, Pengurus) |
| `02-skenario-use-case.md` | Skenario tiap use case |
| `03` – `09-activity-*` | Activity diagram: login, dashboard, data calon penerima, kriteria dan bobot, penilaian dan seleksi, laporan, logout |
| `10` – `16-sequence-*` | Sequence diagram untuk tujuh proses yang sama |
| `17-class-diagram` | Class diagram controller, service, model, dan middleware |
| `18-erd` | Entity relationship diagram basis data SQLite |

Mermaid tidak memiliki notasi use case bawaan, sehingga `01-use-case` digambar dengan `flowchart`.
Untuk mengubah diagram, sunting berkas `.mmd` lalu render ulang, misalnya lewat https://mermaid.live.
