-- My Planner database schema (SQLite)
-- Money is stored as integer cents to avoid rounding errors.

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY,
    username      TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    currency      TEXT NOT NULL DEFAULT 'LKR',
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tasks (
    id           INTEGER PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title        TEXT NOT NULL,
    notes        TEXT,
    due_date     TEXT,                          -- 'YYYY-MM-DD' or NULL
    priority     INTEGER NOT NULL DEFAULT 2,    -- 1 high, 2 normal, 3 low
    is_done      INTEGER NOT NULL DEFAULT 0,
    recurrence   TEXT,                          -- NULL | daily | weekly | monthly
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at TEXT
);

CREATE TABLE IF NOT EXISTS categories (
    id      INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name    TEXT NOT NULL,
    type    TEXT NOT NULL CHECK (type IN ('income', 'expense')),
    color   TEXT NOT NULL DEFAULT '#6b7280'
);

CREATE TABLE IF NOT EXISTS transactions (
    id           INTEGER PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id  INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    amount_cents INTEGER NOT NULL CHECK (amount_cents > 0),
    type         TEXT NOT NULL CHECK (type IN ('income', 'expense')),
    note         TEXT,
    tx_date      TEXT NOT NULL,                 -- 'YYYY-MM-DD'
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS budgets (
    id          INTEGER PRIMARY KEY,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    month       TEXT NOT NULL,                  -- 'YYYY-MM'
    limit_cents INTEGER NOT NULL CHECK (limit_cents > 0),
    UNIQUE (category_id, month)
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id           INTEGER PRIMARY KEY,
    ip           TEXT NOT NULL,
    attempted_at INTEGER NOT NULL               -- unix time
);

CREATE INDEX IF NOT EXISTS idx_tasks_user_due  ON tasks(user_id, is_done, due_date);
CREATE INDEX IF NOT EXISTS idx_tx_user_date    ON transactions(user_id, tx_date);
CREATE INDEX IF NOT EXISTS idx_cat_user        ON categories(user_id, type);
CREATE INDEX IF NOT EXISTS idx_login_ip        ON login_attempts(ip, attempted_at);
