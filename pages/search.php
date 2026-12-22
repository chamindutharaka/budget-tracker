<?php
$query = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 80);
$rows = $tasks = [];
$sum = ['n' => 0, 'income' => 0, 'expense' => 0];
if ($query !== '') {
    $like = '%' . strtr($query, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
    $from = "FROM transactions t LEFT JOIN categories c ON c.id = t.category_id
             WHERE t.user_id = ? AND (t.note LIKE ? ESCAPE '\\' OR COALESCE(c.name, 'Uncategorised') LIKE ? ESCAPE '\\' OR t.amount_cents = ?)";
    $params = [uid(), $like, $like, parse_money($query) ?? -1];
    $sum = q("SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount_cents END), 0) AS income,
              COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount_cents END), 0) AS expense $from", $params)->fetch();
    $rows = q("SELECT t.*, c.name AS category, c.color $from ORDER BY t.tx_date DESC, t.id DESC LIMIT 100", $params)->fetchAll();
    $tasks = q("SELECT * FROM tasks WHERE user_id = ? AND (title LIKE ? ESCAPE '\\' OR notes LIKE ? ESCAPE '\\') ORDER BY is_done, due_date DESC, id DESC LIMIT 50", [uid(), $like, $like])->fetchAll();
}
render('search', compact('query', 'rows', 'tasks', 'sum'), 'Search');
