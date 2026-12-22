-- v5: regular bills (and regular income) and savings goals.
CREATE TABLE bills (
    id           INTEGER PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id  INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    name         TEXT NOT NULL,
    type         TEXT NOT NULL CHECK (type IN ('expense', 'income')),
    amount_cents INTEGER NOT NULL CHECK (amount_cents > 0),
    repeats      TEXT NOT NULL CHECK (repeats IN ('weekly', 'monthly', 'yearly')),
    next_due     TEXT NOT NULL,
    due_day      INTEGER NOT NULL,    -- keeps "the 31st" after a short month
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE bill_payments (
    id             INTEGER PRIMARY KEY,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    bill_id        INTEGER NOT NULL REFERENCES bills(id) ON DELETE CASCADE,
    due_date       TEXT NOT NULL,
    paid_date      TEXT NOT NULL,
    amount_cents   INTEGER NOT NULL CHECK (amount_cents > 0),
    transaction_id INTEGER REFERENCES transactions(id) ON DELETE SET NULL
);
CREATE TABLE goals (
    id           INTEGER PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name         TEXT NOT NULL,
    target_cents INTEGER NOT NULL CHECK (target_cents > 0),
    target_date  TEXT,
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE goal_entries (
    id             INTEGER PRIMARY KEY,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    goal_id        INTEGER NOT NULL REFERENCES goals(id) ON DELETE CASCADE,
    kind           TEXT NOT NULL CHECK (kind IN ('add', 'take')),
    amount_cents   INTEGER NOT NULL CHECK (amount_cents > 0),
    entry_date     TEXT NOT NULL,
    note           TEXT,
    transaction_id INTEGER REFERENCES transactions(id) ON DELETE SET NULL
);
CREATE INDEX idx_bills ON bills(user_id, next_due);
CREATE INDEX idx_bill_payments ON bill_payments(bill_id);
CREATE INDEX idx_goal_entries ON goal_entries(goal_id);
