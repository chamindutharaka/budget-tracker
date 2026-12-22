<?php
// Camping business: bookings, payments received and costs.
declare(strict_types=1);

const CAMP_COSTS = ['Food', 'Transport', 'Gear', 'Staff', 'Site / permits', 'Ads', 'Refund', 'Other'];
const CAMP_PAYMENTS = ['Advance', 'Balance', 'Extra'];

/** Bookings with what was received, spent and is still to collect. */
function load_bookings(?int $onlyId = null): array
{
    $rows = q(
        "SELECT b.*,
                COALESCE(SUM(CASE WHEN e.kind = 'payment' THEN e.amount_cents END), 0) AS received,
                COALESCE(SUM(CASE WHEN e.kind = 'cost'    THEN e.amount_cents END), 0) AS costs
         FROM camp_bookings b LEFT JOIN camp_entries e ON e.booking_id = b.id
         WHERE b.user_id = ?" . ($onlyId ? ' AND b.id = ?' : '') . '
         GROUP BY b.id ORDER BY b.start_date, b.id',
        $onlyId ? [uid(), $onlyId] : [uid()]
    )->fetchAll();
    foreach ($rows as &$b) {
        $b['received'] = (int) $b['received'];
        $b['costs'] = (int) $b['costs'];
        $b['due'] = $b['is_cancelled'] ? 0 : max(0, (int) $b['price_cents'] - $b['received']);
        // A cancelled booking only earns what was actually paid.
        $b['profit'] = ($b['is_cancelled'] ? $b['received'] : max((int) $b['price_cents'], $b['received'])) - $b['costs'];
    }
    unset($b);
    return $rows;
}

/** Money received and spent by the camping business in one month. */
function camp_month(string $month): array
{
    $t = q(
        "SELECT COALESCE(SUM(CASE WHEN kind = 'payment' THEN amount_cents END), 0) AS received,
                COALESCE(SUM(CASE WHEN kind = 'cost'    THEN amount_cents END), 0) AS costs
         FROM camp_entries WHERE user_id = ? AND substr(entry_date, 1, 7) = ?",
        [uid(), $month]
    )->fetch();
    return ['received' => (int) $t['received'], 'costs' => (int) $t['costs'], 'profit' => (int) $t['received'] - (int) $t['costs']];
}

function camp_dates(array $b): string
{
    $s = new DateTime($b['start_date']);
    $e = new DateTime($b['end_date']);
    if ($b['start_date'] === $b['end_date']) {
        return $s->format('D, M j');
    }
    return $s->format('M j') . ' – ' . $e->format($s->format('Y-m') === $e->format('Y-m') ? 'j' : 'M j');
}

/** Validate the booking form. Returns [data, error]. */
function booking_input(array $src): array
{
    $customer = mb_substr(trim((string) ($src['customer'] ?? '')), 0, 80);
    if ($customer === '') {
        return [null, 'Enter the customer name.'];
    }
    $phone = trim((string) ($src['phone'] ?? ''));
    if ($phone !== '' && !preg_match('/^[0-9+() \-]{5,20}$/', $phone)) {
        return [null, 'Check the phone number.'];
    }
    $start = valid_date($src['start_date'] ?? '');
    $end = trim((string) ($src['end_date'] ?? '')) === '' ? $start : valid_date($src['end_date']);
    if (!$start || !$end || $end < $start) {
        return [null, 'Check the dates. The end can\'t be before the start.'];
    }
    $price = parse_money($src['price'] ?? '');
    if ($price === null) {
        return [null, 'Enter the total price.'];
    }
    $people = trim((string) ($src['people'] ?? ''));
    if ($people !== '' && (!preg_match('/^\d{1,4}$/', $people) || (int) $people < 1)) {
        return [null, 'Check the number of people.'];
    }
    return [[
        $customer, $phone ?: null, mb_substr(trim((string) ($src['package'] ?? '')), 0, 120) ?: null, $start, $end,
        $people === '' ? null : (int) $people, $price, mb_substr(trim((string) ($src['note'] ?? '')), 0, 2000) ?: null,
    ], null];
}

/** Record a payment or cost, optionally copied into Money. */
function add_camp_entry(?array $booking, string $kind, string $label, int $cents, string $date, ?string $note, bool $toMoney): void
{
    $txId = null;
    if ($toMoney) {
        $type = $kind === 'payment' ? 'income' : 'expense';
        $text = $label . ' · ' . ($booking ? $booking['customer'] : 'Camping') . ($note ? ' · ' . $note : '');
        q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
            uid(), get_or_create_category($kind === 'payment' ? 'Camping income' : 'Camping costs', $type), $cents, $type, mb_substr($text, 0, 200), $date,
        ]);
        $txId = (int) db()->lastInsertId();
    }
    q('INSERT INTO camp_entries (user_id, booking_id, kind, label, amount_cents, entry_date, note, transaction_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
        uid(), $booking ? $booking['id'] : null, $kind, $label, $cents, $date, $note, $txId,
    ]);
}

/** Handle the shared payment / cost form. Returns an error or null. */
function save_camp_entry(?array $booking, array $src): ?string
{
    $kind = ($src['kind'] ?? '') === 'payment' && $booking ? 'payment' : 'cost';
    $labels = $kind === 'payment' ? CAMP_PAYMENTS : CAMP_COSTS;
    $label = in_array($src['label'] ?? '', $labels, true) ? $src['label'] : end($labels);
    $cents = parse_money($src['amount'] ?? '');
    $date = valid_date($src['entry_date'] ?? '');
    if ($cents === null || !$date) {
        return 'Enter a valid amount and date.';
    }
    db()->beginTransaction();
    add_camp_entry($booking, $kind, $label, $cents, $date, mb_substr(trim((string) ($src['note'] ?? '')), 0, 200) ?: null, !empty($src['to_money']));
    db()->commit();
    flash(($kind === 'payment' ? 'Payment' : 'Cost') . ' of ' . money($cents) . ' saved.');
    return null;
}

/** Delete one entry and its copy in Money. */
function delete_camp_entry(int $id): void
{
    $entry = q('SELECT * FROM camp_entries WHERE id = ? AND user_id = ?', [$id, uid()])->fetch();
    if (!$entry) {
        return;
    }
    db()->beginTransaction();
    q('DELETE FROM camp_entries WHERE id = ?', [$id]);
    if ($entry['transaction_id']) {
        q('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$entry['transaction_id'], uid()]);
    }
    db()->commit();
    flash('Entry deleted.');
}
