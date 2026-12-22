<?php
$today = today();
$month = date('Y-m');

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_task') {
        toggle_task((int) ($_POST['id'] ?? 0));
    } elseif ($action === 'quick_task') {
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            q('INSERT INTO tasks (user_id, title, due_date) VALUES (?, ?, ?)', [uid(), mb_substr($title, 0, 200), $today]);
            flash('Task added for today.');
        }
    } elseif ($action === 'quick_expense') {
        $amount = parse_money($_POST['amount'] ?? '');
        $cat = q('SELECT id, type FROM categories WHERE id = ? AND user_id = ?', [(int) ($_POST['category_id'] ?? 0), uid()])->fetch();
        if ($amount === null || !$cat) {
            flash('Enter a valid amount and category.', 'error');
        } else {
            q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
                uid(), $cat['id'], $amount, $cat['type'], mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 200), $today,
            ]);
            flash('Saved ' . money($amount) . '.');
        }
    }
    redirect('/');
}

// Today's open tasks: overdue, due today, or undated.
$tasks = q(
    "SELECT * FROM tasks WHERE user_id = ? AND is_done = 0 AND (due_date IS NULL OR due_date <= ?)
     ORDER BY due_date IS NULL, due_date, priority, id LIMIT 10",
    [uid(), $today]
)->fetchAll();

$doneToday = (int) q("SELECT COUNT(*) FROM tasks WHERE user_id = ? AND is_done = 1 AND substr(completed_at, 1, 10) = ?", [uid(), $today])->fetchColumn();

$totals = q(
    "SELECT
        COALESCE(SUM(CASE WHEN type = 'income'  THEN amount_cents END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount_cents END), 0) AS expense
     FROM transactions WHERE user_id = ? AND substr(tx_date, 1, 7) = ?",
    [uid(), $month]
)->fetch();

$spentToday = (int) q("SELECT COALESCE(SUM(amount_cents), 0) FROM transactions WHERE user_id = ? AND type = 'expense' AND tx_date = ?", [uid(), $today])->fetchColumn();

// Spending per expense category this month, with budget limits.
$byCategory = q(
    "SELECT c.id, c.name, c.color,
            COALESCE(SUM(t.amount_cents), 0) AS spent,
            b.limit_cents
     FROM categories c
     LEFT JOIN transactions t ON t.category_id = c.id AND substr(t.tx_date, 1, 7) = ?
     LEFT JOIN budgets b ON b.category_id = c.id AND b.month = ?
     WHERE c.user_id = ? AND c.type = 'expense'
     GROUP BY c.id
     HAVING spent > 0 OR b.limit_cents IS NOT NULL
     ORDER BY spent DESC",
    [$month, $month, uid()]
)->fetchAll();

$totalBudget = 0;
foreach ($byCategory as $row) {
    $totalBudget += (int) $row['limit_cents'];
}

$recent = q(
    "SELECT t.*, c.name AS category, c.color FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     WHERE t.user_id = ? ORDER BY t.tx_date DESC, t.id DESC LIMIT 6",
    [uid()]
)->fetchAll();

$expenseCats = categories('expense');
$incomeCats  = categories('income');

$accounts = load_accounts(false);
$accTotals = account_totals($accounts);
$dues = upcoming_dues($accounts, 7);

render('dashboard', compact(
    'tasks', 'doneToday', 'totals', 'spentToday', 'byCategory', 'totalBudget', 'recent', 'expenseCats', 'incomeCats', 'month',
    'accounts', 'accTotals', 'dues'
), 'Dashboard');
