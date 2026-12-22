-- v3: loans from friends, and Uber / PickMe ride tracking.

-- Rebuild accounts without the fixed list of kinds, so new kinds can be added
-- later without touching the table (PHP's ACCOUNT_KINDS checks the value).
CREATE TABLE accounts_new (
    id                  INTEGER PRIMARY KEY,
    user_id             INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    kind                TEXT NOT NULL,
    name                TEXT NOT NULL,
    party               TEXT,
    reference           TEXT,
    details             TEXT,
    interest_rate       REAL,
    rate_period         TEXT NOT NULL DEFAULT 'year' CHECK (rate_period IN ('year', 'month')),
    credit_limit_cents  INTEGER,
    installment_cents   INTEGER,
    due_day             INTEGER,
    due_date            TEXT,
    start_date          TEXT,
    current_value_cents INTEGER,
    notes               TEXT,
    is_closed           INTEGER NOT NULL DEFAULT 0,
    created_at          TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO accounts_new (id, user_id, kind, name, party, reference, details, interest_rate, rate_period, credit_limit_cents,
        installment_cents, due_day, due_date, start_date, current_value_cents, notes, is_closed, created_at)
    SELECT id, user_id, kind, name, party, reference, details, interest_rate, rate_period, credit_limit_cents,
        installment_cents, due_day, due_date, start_date, current_value_cents, notes, is_closed, created_at FROM accounts;
DROP TABLE accounts;
ALTER TABLE accounts_new RENAME TO accounts;
CREATE INDEX idx_accounts_user ON accounts(user_id, is_closed, kind);

-- One row per day (or shift) per app.
CREATE TABLE rides (
    id               INTEGER PRIMARY KEY,
    user_id          INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    ride_date        TEXT NOT NULL,
    platform         TEXT NOT NULL,
    fares_cents      INTEGER NOT NULL CHECK (fares_cents > 0),
    commission_cents INTEGER NOT NULL DEFAULT 0 CHECK (commission_cents >= 0),
    fuel_cents       INTEGER NOT NULL DEFAULT 0 CHECK (fuel_cents >= 0),
    other_cents      INTEGER NOT NULL DEFAULT 0 CHECK (other_cents >= 0),
    trips            INTEGER,
    km               REAL,
    hours            REAL,
    note             TEXT,
    income_tx_id     INTEGER REFERENCES transactions(id) ON DELETE SET NULL,
    cost_tx_id       INTEGER REFERENCES transactions(id) ON DELETE SET NULL,
    created_at       TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_rides_user_date ON rides(user_id, ride_date);
