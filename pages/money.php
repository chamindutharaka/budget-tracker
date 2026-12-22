<?php
$month = valid_month($_GET['month'] ?? '') ?? date('Y-m');
$filter = $_GET['type'] ?? 'all';
if (!in_array($filter, ['all', 'income', 'expense'], true)) {
    $filter = 'all';
}

/** Validate a transaction form. Returns [data, error]. */
function tx_input(array $src): array
{
    $amount = parse_money($src['amount'] ?? '');
    if ($amount === null) {
        return [null, 'Enter an amount greater than zero, e.g. 1250 or 1250.50.'];
    }
    $cat = q('SELECT id, type FROM categories WHERE id = ? AND user_id = ?', [(int) ($src['category_id'] ?? 0), uid()])->fetch();
    if (!$cat) {
        return [null, 'Pick a category.'];
    }
    $date = valid_date($src['tx_date'] ?? '');
    if (!$date) {
        return [null, 'That date is not valid.'];
    }
    return [[
        'amount'   => $amount,
        'category' => (int) $cat['id'],
        'type'     => $cat['type'],
        'note'     => mb_substr(trim((string) ($src['note'] ?? '')), 0, 200) ?: null,
        'date'     => $date,
    ], null];
}

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        [$d, $err] = tx_input($_POST);
        if ($err) {
            flash($err, 'error');
        } elseif ($action === 'add') {
            q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
                uid(), $d['category'], $d['amount'], $d['type'], $d['note'], $d['date'],
            ]);
            flash(($d['type'] === 'income' ? 'Income' : 'Expense') . ' of ' . money($d['amount']) . ' saved.');
            $month = substr($d['date'], 0, 7);
        } else {
            q('UPDATE transactions SET category_id = ?, amount_cents = ?, type = ?, note = ?, tx_date = ? WHERE id = ? AND user_id = ?', [
                $d['category'], $d['amount'], $d['type'], $d['note'], $d['date'], $id, uid(),
            ]);
            flash('Entry updated.');
            $month = substr($d['date'], 0, 7);
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$id, uid()]);
        flash('Entry deleted.');
    }
    redirect('/money?month=' . $month);
}

$where = 't.user_id = ? AND substr(t.tx_date, 1, 7) = ?';
$params = [uid(), $month];
if ($filter !== 'all') {
    $where .= ' AND t.type = ?';
    $params[] = $filter;
}

$rows = q(
    "SELECT t.*, c.name AS category, c.color FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     WHERE $where ORDER BY t.tx_date DESC, t.id DESC",
    $params
)->fetchAll();

$totals = q(
    "SELECT
        COALESCE(SUM(CASE WHEN type = 'income'  THEN amount_cents END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount_cents END), 0) AS expense
     FROM transactions WHERE user_id = ? AND substr(tx_date, 1, 7) = ?",
    [uid(), $month]
)->fetch();

// Last 6 months for the trend bars.
$trend = [];
for ($i = 5; $i >= 0; $i--) {
    $m = shift_month($month, -$i);
    $trend[$m] = ['income' => 0, 'expense' => 0];
}
$trendRows = q(
    "SELECT substr(tx_date, 1, 7) AS m, type, SUM(amount_cents) AS total FROM transactions
     WHERE user_id = ? AND substr(tx_date, 1, 7) BETWEEN ? AND ? GROUP BY m, type",
    [uid(), array_key_first($trend), $month]
)->fetchAll();
foreach ($trendRows as $r) {
    $trend[$r['m']][$r['type']] = (int) $r['total'];
}

// Group rows by date for display.
$byDate = [];
foreach ($rows as $r) {
    $byDate[$r['tx_date']][] = $r;
}

$editing = null;
if (isset($_GET['edit'])) {
    $editing = q('SELECT * FROM transactions WHERE id = ? AND user_id = ?', [(int) $_GET['edit'], uid()])->fetch() ?: null;
}

$expenseCats = categories_by_use('expense');
$incomeCats  = categories_by_use('income');
$defaultDate = ($month === date('Y-m')) ? today() : $month . '-01';

render('money', compact('month', 'filter', 'byDate', 'totals', 'trend', 'editing', 'expenseCats', 'incomeCats', 'defaultDate'), 'Money');
