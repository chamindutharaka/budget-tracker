<?php
// Downloads: CSV of transactions / tasks, or a full copy of the database.
$type = $_GET['type'] ?? '';
$stamp = date('Y-m-d');

function send_csv(string $filename, array $header, iterable $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens UTF-8 correctly
    fputcsv($out, $header);
    foreach ($rows as $r) {
        // Stop spreadsheet formula injection from notes like "=HYPERLINK(...)".
        $r = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) && !is_numeric($v) ? "'" . $v : $v, $r);
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

if ($type === 'transactions') {
    $rows = q(
        "SELECT t.tx_date, t.type, COALESCE(c.name, 'Uncategorised'), printf('%.2f', t.amount_cents / 100.0), COALESCE(t.note, '')
         FROM transactions t LEFT JOIN categories c ON c.id = t.category_id
         WHERE t.user_id = ? ORDER BY t.tx_date, t.id",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    send_csv("transactions-$stamp.csv", ['Date', 'Type', 'Category', 'Amount', 'Note'], $rows);
}

if ($type === 'tasks') {
    $rows = q(
        "SELECT title, COALESCE(due_date, ''), CASE priority WHEN 1 THEN 'High' WHEN 3 THEN 'Low' ELSE 'Normal' END,
                CASE is_done WHEN 1 THEN 'Done' ELSE 'Open' END, COALESCE(recurrence, ''), COALESCE(completed_at, ''), COALESCE(notes, '')
         FROM tasks WHERE user_id = ? ORDER BY is_done, due_date",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    send_csv("tasks-$stamp.csv", ['Title', 'Due', 'Priority', 'Status', 'Repeats', 'Completed at', 'Notes'], $rows);
}

if ($type === 'accounts') {
    $rows = q(
        "SELECT a.kind, a.name, COALESCE(a.party, ''), e.entry_date, e.kind,
                printf('%.2f', e.amount_cents / 100.0), COALESCE(e.note, ''), CASE a.is_closed WHEN 1 THEN 'Closed' ELSE 'Open' END
         FROM account_entries e JOIN accounts a ON a.id = e.account_id
         WHERE e.user_id = ? ORDER BY a.kind, a.name, e.entry_date, e.id",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    $labelled = (function () use ($rows) {
        foreach ($rows as $r) {
            $kind = $r[0];
            $r[0] = ACCOUNT_KINDS[$kind]['label'] ?? $kind;
            $r[4] = $r[6] === 'Opening amount' ? 'Opening amount' : (entry_kinds($kind)[$r[4]][0] ?? $r[4]);
            yield $r;
        }
    })();
    send_csv("accounts-$stamp.csv", ['Type', 'Name', 'With', 'Date', 'Entry', 'Amount', 'Note', 'Status'], $labelled);
}

if ($type === 'rides') {
    $rows = q(
        "SELECT ride_date, platform, printf('%.2f', fares_cents / 100.0), printf('%.2f', commission_cents / 100.0),
                printf('%.2f', fuel_cents / 100.0), printf('%.2f', other_cents / 100.0),
                printf('%.2f', (fares_cents - commission_cents - fuel_cents - other_cents) / 100.0),
                trips, km, hours, COALESCE(note, '')
         FROM rides WHERE user_id = ? ORDER BY ride_date, id",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    send_csv("rides-$stamp.csv", ['Date', 'App', 'Earned', 'Commission', 'Fuel', 'Other costs', 'Profit', 'Trips', 'Km', 'Hours', 'Note'], $rows);
}

if ($type === 'camping') {
    $rows = q(
        "SELECT e.entry_date, COALESCE(b.customer, 'General'), COALESCE(b.package, ''), COALESCE(b.start_date, ''), CASE e.kind WHEN 'payment' THEN 'Payment' ELSE 'Cost' END,
                e.label, printf('%.2f', e.amount_cents / 100.0), COALESCE(e.note, '')
         FROM camp_entries e LEFT JOIN camp_bookings b ON b.id = e.booking_id WHERE e.user_id = ? ORDER BY e.entry_date, e.id",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    send_csv("camping-$stamp.csv", ['Date', 'Customer', 'Trip / gear', 'Camp date', 'Type', 'For', 'Amount', 'Note'], $rows);
}

if ($type === 'bills') {
    $rows = q(
        "SELECT p.paid_date, b.name, p.due_date, CASE b.type WHEN 'income' THEN 'Received' ELSE 'Paid' END, printf('%.2f', p.amount_cents / 100.0)
         FROM bill_payments p JOIN bills b ON b.id = p.bill_id WHERE p.user_id = ? ORDER BY p.paid_date, p.id",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    send_csv("bills-$stamp.csv", ['Date', 'Bill', 'Due', 'Type', 'Amount'], $rows);
}

if ($type === 'goals') {
    $rows = q(
        "SELECT e.entry_date, g.name, CASE e.kind WHEN 'add' THEN 'Added' ELSE 'Taken out' END, printf('%.2f', e.amount_cents / 100.0), COALESCE(e.note, '')
         FROM goal_entries e JOIN goals g ON g.id = e.goal_id WHERE e.user_id = ? ORDER BY e.entry_date, e.id",
        [uid()]
    );
    $rows->setFetchMode(PDO::FETCH_NUM);
    send_csv("savings-$stamp.csv", ['Date', 'Goal', 'Type', 'Amount', 'Note'], $rows);
}

if ($type === 'db') {
    // Make a consistent snapshot, then stream it.
    $tmp = snapshot_db(db(), 'download');
    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="planner-backup-' . $stamp . '.db"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
    exit;
}

not_found();
