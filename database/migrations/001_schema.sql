-- CAGAR FOUNDATION - skema basis data SQLite
-- Aman dijalankan ulang: seluruh objek memakai IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('admin','penilai','pengurus')),
    must_change_password INTEGER NOT NULL DEFAULT 1 CHECK (must_change_password IN (0,1)),
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
    last_login_at TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS donation_batches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    donation_type TEXT NOT NULL,
    quota INTEGER NOT NULL DEFAULT 0 CHECK (quota >= 0),
    period_label TEXT NOT NULL DEFAULT '',
    notes TEXT NOT NULL DEFAULT '',
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS alternatives (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    need_type TEXT NOT NULL,
    batch_id INTEGER NOT NULL REFERENCES donation_batches(id) ON DELETE RESTRICT,
    eligibility_status TEXT NOT NULL DEFAULT 'menunggu'
        CHECK (eligibility_status IN ('menunggu','layak','tidak_layak')),
    verification_note TEXT NOT NULL DEFAULT '',
    verified_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    verified_at TEXT,
    registered_at TEXT NOT NULL DEFAULT (date('now','localtime')),
    is_archived INTEGER NOT NULL DEFAULT 0 CHECK (is_archived IN (0,1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_alternatives_batch ON alternatives(batch_id, is_archived);
CREATE INDEX IF NOT EXISTS idx_alternatives_status ON alternatives(eligibility_status);

CREATE TABLE IF NOT EXISTS criteria (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    indicator TEXT NOT NULL DEFAULT '',
    attribute TEXT NOT NULL CHECK (attribute IN ('benefit','cost')),
    sort_order INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS subcriteria (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    criterion_id INTEGER NOT NULL REFERENCES criteria(id) ON DELETE CASCADE,
    score INTEGER NOT NULL CHECK (score BETWEEN 1 AND 5),
    label TEXT NOT NULL,
    source TEXT NOT NULL DEFAULT 'rancangan' CHECK (source IN ('dokumen','rancangan')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    UNIQUE (criterion_id, score)
);

CREATE TABLE IF NOT EXISTS weight_versions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    version_no INTEGER NOT NULL UNIQUE,
    label TEXT NOT NULL,
    note TEXT NOT NULL DEFAULT '',
    is_active INTEGER NOT NULL DEFAULT 0 CHECK (is_active IN (0,1)),
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS weight_details (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    weight_version_id INTEGER NOT NULL REFERENCES weight_versions(id) ON DELETE CASCADE,
    criterion_id INTEGER NOT NULL REFERENCES criteria(id) ON DELETE RESTRICT,
    weight REAL NOT NULL CHECK (weight > 0 AND weight <= 1),
    UNIQUE (weight_version_id, criterion_id)
);

CREATE TABLE IF NOT EXISTS assessments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_id INTEGER NOT NULL REFERENCES donation_batches(id) ON DELETE RESTRICT,
    alternative_id INTEGER NOT NULL REFERENCES alternatives(id) ON DELETE CASCADE,
    criterion_id INTEGER NOT NULL REFERENCES criteria(id) ON DELETE RESTRICT,
    score INTEGER NOT NULL CHECK (score BETWEEN 1 AND 5),
    assessed_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    UNIQUE (batch_id, alternative_id, criterion_id)
);
CREATE INDEX IF NOT EXISTS idx_assessments_alt ON assessments(alternative_id);

CREATE TABLE IF NOT EXISTS calculation_runs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_id INTEGER NOT NULL REFERENCES donation_batches(id) ON DELETE RESTRICT,
    weight_version_id INTEGER NOT NULL REFERENCES weight_versions(id) ON DELETE RESTRICT,
    run_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    alternative_count INTEGER NOT NULL,
    excluded_count INTEGER NOT NULL DEFAULT 0,
    quota_snapshot INTEGER NOT NULL DEFAULT 0,
    tie_breaker TEXT NOT NULL DEFAULT 'none',
    min_c5_score INTEGER NOT NULL DEFAULT 1,
    input_hash TEXT NOT NULL,
    is_latest INTEGER NOT NULL DEFAULT 1 CHECK (is_latest IN (0,1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_runs_batch ON calculation_runs(batch_id, is_latest);

-- Snapshot nilai masukan (raw_score, weight) tersimpan bersama hasil normalisasi
-- sehingga setiap proses perhitungan dapat diperiksa ulang.
CREATE TABLE IF NOT EXISTS normalization_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    run_id INTEGER NOT NULL REFERENCES calculation_runs(id) ON DELETE CASCADE,
    alternative_id INTEGER NOT NULL REFERENCES alternatives(id) ON DELETE CASCADE,
    criterion_id INTEGER NOT NULL REFERENCES criteria(id) ON DELETE RESTRICT,
    raw_score INTEGER NOT NULL CHECK (raw_score BETWEEN 1 AND 5),
    reference_value INTEGER NOT NULL,
    normalized_value REAL NOT NULL,
    weight REAL NOT NULL,
    weighted_value REAL NOT NULL,
    UNIQUE (run_id, alternative_id, criterion_id)
);

CREATE TABLE IF NOT EXISTS preference_results (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    run_id INTEGER NOT NULL REFERENCES calculation_runs(id) ON DELETE CASCADE,
    alternative_id INTEGER NOT NULL REFERENCES alternatives(id) ON DELETE CASCADE,
    preference_value REAL NOT NULL,
    rank INTEGER NOT NULL,
    position INTEGER NOT NULL,
    is_tied INTEGER NOT NULL DEFAULT 0 CHECK (is_tied IN (0,1)),
    within_quota INTEGER NOT NULL DEFAULT 0 CHECK (within_quota IN (0,1)),
    UNIQUE (run_id, alternative_id)
);
CREATE INDEX IF NOT EXISTS idx_pref_run ON preference_results(run_id, position);

-- Setiap perubahan keputusan menambah baris baru; baris lama ditandai is_current = 0
-- sehingga riwayat keputusan dan koreksi tetap tersimpan.
CREATE TABLE IF NOT EXISTS donation_decisions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    run_id INTEGER NOT NULL REFERENCES calculation_runs(id) ON DELETE CASCADE,
    batch_id INTEGER NOT NULL REFERENCES donation_batches(id) ON DELETE RESTRICT,
    alternative_id INTEGER NOT NULL REFERENCES alternatives(id) ON DELETE CASCADE,
    status TEXT NOT NULL CHECK (status IN ('disetujui','tidak_disetujui','menunggu')),
    note TEXT NOT NULL DEFAULT '',
    decided_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    is_current INTEGER NOT NULL DEFAULT 1 CHECK (is_current IN (0,1)),
    decided_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_decisions_current ON donation_decisions(batch_id, alternative_id, is_current);

CREATE TABLE IF NOT EXISTS activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    action TEXT NOT NULL,
    entity TEXT NOT NULL DEFAULT '',
    entity_id INTEGER,
    description TEXT NOT NULL DEFAULT '',
    ip_address TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_logs_created ON activity_logs(created_at);

CREATE TABLE IF NOT EXISTS system_settings (
    setting_key TEXT PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL,
    ip_address TEXT NOT NULL,
    success INTEGER NOT NULL DEFAULT 0 CHECK (success IN (0,1)),
    attempted_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);
CREATE INDEX IF NOT EXISTS idx_login_attempts ON login_attempts(username, ip_address, attempted_at);
