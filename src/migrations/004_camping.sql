-- v4: camping business: bookings, payments received and costs.
CREATE TABLE camp_bookings (
    id           INTEGER PRIMARY KEY,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    customer     TEXT NOT NULL,
    phone        TEXT,
    package      TEXT,                -- trip, place or gear rented
    start_date   TEXT NOT NULL,
    end_date     TEXT NOT NULL,
    people       INTEGER,
    price_cents  INTEGER NOT NULL CHECK (price_cents > 0),
    is_cancelled INTEGER NOT NULL DEFAULT 0,
    note         TEXT,
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- booking_id is NULL for general business costs (new tents, repairs, ads...).
CREATE TABLE camp_entries (
    id             INTEGER PRIMARY KEY,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    booking_id     INTEGER REFERENCES camp_bookings(id) ON DELETE CASCADE,
    kind           TEXT NOT NULL CHECK (kind IN ('payment', 'cost')),
    label          TEXT NOT NULL,
    amount_cents   INTEGER NOT NULL CHECK (amount_cents > 0),
    entry_date     TEXT NOT NULL,
    note           TEXT,
    transaction_id INTEGER REFERENCES transactions(id) ON DELETE SET NULL,
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_camp_bookings ON camp_bookings(user_id, start_date);
CREATE INDEX idx_camp_entries  ON camp_entries(user_id, entry_date);
CREATE INDEX idx_camp_entries_booking ON camp_entries(booking_id);
