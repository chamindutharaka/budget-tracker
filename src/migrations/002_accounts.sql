-- v2: loans, gold pawning, credit cards, money lent, business investments.

CREATE TABLE IF NOT EXISTS accounts (
    id                  INTEGER PRIMARY KEY,
    user_id             INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    kind                TEXT NOT NULL CHECK (kind IN ('loan', 'pawn', 'card', 'lent', 'investment')),
    name                TEXT NOT NULL,
    party               TEXT,              -- bank, pawn shop, person or business
    reference           TEXT,              -- loan no, pawn ticket no, card last 4 digits
    details             TEXT,              -- e.g. gold items, weight and karat
    interest_rate       REAL,              -- percent
    rate_period         TEXT NOT NULL DEFAULT 'year' CHECK (rate_period IN ('year', 'month')),
    credit_limit_cents  INTEGER,           -- credit cards
    installment_cents   INTEGER,           -- monthly installment / minimum payment
    due_day             INTEGER,           -- day of month a payment is due (loans, cards)
    due_date            TEXT,              -- pawn maturity / date money should come back
    start_date          TEXT,
    current_value_cents INTEGER,           -- investments: what it is worth now
    notes               TEXT,
    is_closed           INTEGER NOT NULL DEFAULT 0,
    created_at          TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- add    = balance goes up   (borrowed, card purchase, lent, invested)
-- reduce = balance goes down (repayment, got back, capital withdrawn)
-- charge = interest/fee added to the balance (loans, cards)
-- extra  = interest/profit paid or received, balance unchanged (pawn interest, profit)
CREATE TABLE IF NOT EXISTS account_entries (
    id             INTEGER PRIMARY KEY,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    account_id     INTEGER NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
    kind           TEXT NOT NULL CHECK (kind IN ('add', 'reduce', 'charge', 'extra')),
    amount_cents   INTEGER NOT NULL CHECK (amount_cents > 0),
    entry_date     TEXT NOT NULL,
    note           TEXT,
    transaction_id INTEGER REFERENCES transactions(id) ON DELETE SET NULL,
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_accounts_user   ON accounts(user_id, is_closed, kind);
CREATE INDEX IF NOT EXISTS idx_entries_account ON account_entries(account_id, entry_date);
