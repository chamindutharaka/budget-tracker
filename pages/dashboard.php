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

// Budget progress only counts categories that have a limit.
$budget = q(
    "SELECT COALESCE(SUM(b.limit_cents), 0) AS total,
            COALESCE(SUM((SELECT SUM(amount_cents) FROM transactions t WHERE t.category_id = b.category_id AND substr(t.tx_date, 1, 7) = b.month)), 0) AS spent
     FROM budgets b WHERE b.user_id = ? AND b.month = ?",
    [uid(), $month]
)->fetch();

$recent = q(
    "SELECT t.*, c.name AS category, c.color FROM transactions t
     LEFT JOIN categories c ON c.id = t.category_id
     WHERE t.user_id = ? ORDER BY t.tx_date DESC, t.id DESC LIMIT 5",
    [uid()]
)->fetchAll();

$accounts = load_accounts(false);
$accTotals = account_totals($accounts);
$bookings = load_bookings();
$coming = coming_up(upcoming_dues($accounts, 7), $bookings, 7, load_bills());
$goals = load_goals();
$ridesProfit = q('SELECT SUM(fares_cents - commission_cents - fuel_cents - other_cents) FROM rides WHERE user_id = ? AND substr(ride_date, 1, 7) = ?', [uid(), $month])->fetchColumn();
$camp = camp_month($month);

render('dashboard', compact('tasks', 'doneToday', 'totals', 'budget', 'recent', 'accounts', 'accTotals', 'coming', 'ridesProfit', 'camp', 'bookings', 'goals'), 'Home');
