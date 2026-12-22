<?php
// Regular bills / income, and savings goals.
declare(strict_types=1);

const BILL_REPEATS = ['monthly' => 'Every month', 'weekly' => 'Every week', 'yearly' => 'Every year'];

function load_bills(): array
{
    return q(
        'SELECT b.*, c.name AS category, c.color FROM bills b LEFT JOIN categories c ON c.id = b.category_id
         WHERE b.user_id = ? ORDER BY b.next_due, b.name COLLATE NOCASE',
        [uid()]
    )->fetchAll();
}

function find_bill(int $id): ?array
{
    return q('SELECT * FROM bills WHERE id = ? AND user_id = ?', [$id, uid()])->fetch() ?: null;
}

/** The due date after $date. */
function bill_next(string $date, string $repeats, int $day): string
{
    if ($repeats === 'weekly') {
        return (new DateTime($date))->modify('+7 days')->format('Y-m-d');
    }
    return date_for_day(shift_month(substr($date, 0, 7), $repeats === 'yearly' ? 12 : 1), $day);
}

/** What is still due by the end of this month, late ones included. */
function bills_left_this_month(array $bills): array
{
    $left = ['expense' => 0, 'income' => 0];
    $end = date('Y-m-t');
    foreach ($bills as $b) {
        for ($d = $b['next_due'], $i = 0; $d <= $end && $i < 500; $d = bill_next($d, $b['repeats'], (int) $b['due_day']), $i++) {
            $left[$b['type']] += (int) $b['amount_cents'];
        }
    }
    return $left;
}

/** Add or update a bill. Returns an error or null. */
function save_bill(?array $bill, array $src): ?string
{
    $name = mb_substr(trim((string) ($src['name'] ?? '')), 0, 80);
    $cents = parse_money($src['amount'] ?? '');
    $due = valid_date($src['next_due'] ?? '');
    $repeats = (string) ($src['repeats'] ?? '');
    $cat = q('SELECT id, type FROM categories WHERE id = ? AND user_id = ?', [(int) ($src['category_id'] ?? 0), uid()])->fetch();
    if ($name === '' || $cents === null || !$due || !isset(BILL_REPEATS[$repeats])) {
        return 'Enter a name, amount and date.';
    }
    if (!$cat) {
        return 'Pick a category.';
    }
    // Only a changed date moves the day, so a bill for the 31st survives February.
    $day = $bill && $bill['next_due'] === $due ? (int) $bill['due_day'] : (int) substr($due, 8, 2);
    $data = [$name, $cat['id'], $cat['type'], $cents, $repeats, $due, $day];
    if ($bill) {
        q('UPDATE bills SET name = ?, category_id = ?, type = ?, amount_cents = ?, repeats = ?, next_due = ?, due_day = ? WHERE id = ?', array_merge($data, [$bill['id']]));
    } else {
        q('INSERT INTO bills (name, category_id, type, amount_cents, repeats, next_due, due_day, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array_merge($data, [uid()]));
    }
    return null;
}

/** Record a payment in Money and move the bill to its next date. Returns an error or null. */
function pay_bill(int $id, string $due, $amount, $date): ?string
{
    $cents = parse_money($amount);
    $date = valid_date($date);
    if ($cents === null || !$date) {
        return 'Enter a valid amount and date.';
    }
    db()->exec('BEGIN IMMEDIATE');
    $bill = find_bill($id);
    // The form carries the date it was opened for, so a repeat tap can't pay two months.
    if (!$bill || $bill['next_due'] !== $due) {
        db()->exec('ROLLBACK');
        return 'That one is already recorded.';
    }
    q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
        uid(), $bill['category_id'], $cents, $bill['type'], $bill['name'], $date,
    ]);
    $tx = (int) db()->lastInsertId();
    q('INSERT INTO bill_payments (user_id, bill_id, due_date, paid_date, amount_cents, transaction_id) VALUES (?, ?, ?, ?, ?, ?)', [uid(), $id, $due, $date, $cents, $tx]);
    q('UPDATE bills SET next_due = ? WHERE id = ?', [bill_next($due, $bill['repeats'], (int) $bill['due_day']), $id]);
    db()->exec('COMMIT');
    return null;
}

/** Remove a payment and its Money entry; the bill becomes due again if it was the latest one. */
function undo_bill_payment(int $id): void
{
    $p = q('SELECT p.*, b.next_due, b.repeats, b.due_day FROM bill_payments p JOIN bills b ON b.id = p.bill_id WHERE p.id = ? AND p.user_id = ?', [$id, uid()])->fetch();
    if (!$p) {
        return;
    }
    db()->beginTransaction();
    q('DELETE FROM bill_payments WHERE id = ?', [$id]);
    if ($p['transaction_id']) {
        q('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$p['transaction_id'], uid()]);
    }
    if ($p['next_due'] === bill_next($p['due_date'], $p['repeats'], (int) $p['due_day'])) {
        q('UPDATE bills SET next_due = ? WHERE id = ?', [$p['due_date'], $p['bill_id']]);
    }
    db()->commit();
}

/* ----------------------------------------------------------- savings goals */

function load_goals(?int $onlyId = null): array
{
    $rows = q(
        "SELECT g.*, COALESCE(SUM(CASE e.kind WHEN 'add' THEN e.amount_cents WHEN 'take' THEN -e.amount_cents END), 0) AS saved
         FROM goals g LEFT JOIN goal_entries e ON e.goal_id = g.id
         WHERE g.user_id = ?" . ($onlyId ? ' AND g.id = ?' : '') . ' GROUP BY g.id ORDER BY g.target_date IS NULL, g.target_date, g.name COLLATE NOCASE',
        $onlyId ? [uid(), $onlyId] : [uid()]
    )->fetchAll();
    foreach ($rows as &$g) {
        $g['saved'] = (int) $g['saved'];
        $g['left'] = max(0, (int) $g['target_cents'] - $g['saved']);
        $g['pct'] = min(100, $g['saved'] / (int) $g['target_cents'] * 100);
        $g['monthly'] = null;
        if ($g['left'] && $g['target_date'] && $g['target_date'] > today()) {
            $days = (new DateTime(today()))->diff(new DateTime($g['target_date']))->days;
            $g['monthly'] = (int) ceil($g['left'] / max(1, $days / 30.44));
        }
    }
    unset($g);
    return $rows;
}

/** Returns [data, error]. */
function goal_input(array $src): array
{
    $name = mb_substr(trim((string) ($src['name'] ?? '')), 0, 80);
    $target = parse_money($src['target'] ?? '');
    $rawDate = trim((string) ($src['target_date'] ?? ''));
    $date = $rawDate === '' ? null : valid_date($rawDate);
    if ($name === '' || $target === null || ($rawDate !== '' && !$date)) {
        return [null, 'Enter a name and the amount you want to save.'];
    }
    return [[$name, $target, $date], null];
}

/** Returns an error or null. */
function add_goal_entry(array $goal, array $src): ?string
{
    $kind = ($src['kind'] ?? '') === 'take' ? 'take' : 'add';
    $cents = parse_money($src['amount'] ?? '');
    $date = valid_date($src['entry_date'] ?? '');
    if ($cents === null || !$date) {
        return 'Enter a valid amount and date.';
    }
    if ($kind === 'take' && $cents > $goal['saved']) {
        return 'You have only saved ' . money($goal['saved']) . ' for this.';
    }
    $note = mb_substr(trim((string) ($src['note'] ?? '')), 0, 200) ?: null;
    db()->beginTransaction();
    $tx = null;
    if (!empty($src['to_money'])) {
        $type = $kind === 'add' ? 'expense' : 'income';
        q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
            uid(), get_or_create_category($kind === 'add' ? 'Savings' : 'From savings', $type), $cents, $type, $goal['name'], $date,
        ]);
        $tx = (int) db()->lastInsertId();
    }
    q('INSERT INTO goal_entries (user_id, goal_id, kind, amount_cents, entry_date, note, transaction_id) VALUES (?, ?, ?, ?, ?, ?, ?)', [uid(), $goal['id'], $kind, $cents, $date, $note, $tx]);
    db()->commit();
    return null;
}
