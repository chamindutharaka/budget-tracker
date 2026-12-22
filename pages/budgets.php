<?php
$month = valid_month($_GET['month'] ?? '') ?? date('Y-m');

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $month = valid_month($_POST['month'] ?? '') ?? $month;

    if ($action === 'save_limits') {
        $limits = is_array($_POST['limit'] ?? null) ? $_POST['limit'] : [];
        $bad = 0;
        db()->beginTransaction();
        foreach (categories('expense') as $cat) {
            $raw = trim((string) ($limits[$cat['id']] ?? ''));
            if ($raw === '' || $raw === '0') {
                q('DELETE FROM budgets WHERE category_id = ? AND month = ? AND user_id = ?', [$cat['id'], $month, uid()]);
                continue;
            }
            $cents = parse_money($raw);
            if ($cents === null) {
                $bad++;
                continue;
            }
            q(
                'INSERT INTO budgets (user_id, category_id, month, limit_cents) VALUES (?, ?, ?, ?)
                 ON CONFLICT (category_id, month) DO UPDATE SET limit_cents = excluded.limit_cents',
                [uid(), $cat['id'], $month, $cents]
            );
        }
        db()->commit();
        flash($bad ? "Saved, but $bad amount(s) were not valid numbers and were skipped." : 'Budget saved.', $bad ? 'error' : 'ok');
    } elseif ($action === 'copy_previous') {
        $prev = shift_month($month, -1);
        $n = q(
            'INSERT OR IGNORE INTO budgets (user_id, category_id, month, limit_cents)
             SELECT user_id, category_id, ?, limit_cents FROM budgets WHERE user_id = ? AND month = ?',
            [$month, uid(), $prev]
        )->rowCount();
        flash($n ? "Copied $n budget(s) from " . month_label($prev) . '.' : 'Nothing to copy from ' . month_label($prev) . '.');
    } elseif ($action === 'add_category') {
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 50);
        $type = ($_POST['type'] ?? '') === 'income' ? 'income' : 'expense';
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_POST['color'] ?? '')) ? $_POST['color'] : '#6b7280';
        if ($name === '') {
            flash('Give the category a name.', 'error');
        } else {
            q('INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)', [uid(), $name, $type, $color]);
            flash("Category \"$name\" added.");
        }
    } elseif ($action === 'rename_category') {
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 50);
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($_POST['color'] ?? '')) ? $_POST['color'] : '#6b7280';
        if ($name !== '') {
            q('UPDATE categories SET name = ?, color = ? WHERE id = ? AND user_id = ?', [$name, $color, (int) ($_POST['id'] ?? 0), uid()]);
            flash('Category updated.');
        }
    } elseif ($action === 'delete_category') {
        q('DELETE FROM categories WHERE id = ? AND user_id = ?', [(int) ($_POST['id'] ?? 0), uid()]);
        flash('Category deleted. Its past entries are kept as "Uncategorised".');
    }
    redirect('/budgets?month=' . $month);
}

$rows = q(
    "SELECT c.id, c.name, c.color, b.limit_cents,
            COALESCE((SELECT SUM(amount_cents) FROM transactions t
                      WHERE t.category_id = c.id AND substr(t.tx_date, 1, 7) = ?), 0) AS spent
     FROM categories c
     LEFT JOIN budgets b ON b.category_id = c.id AND b.month = ?
     WHERE c.user_id = ? AND c.type = 'expense'
     ORDER BY c.name",
    [$month, $month, uid()]
)->fetchAll();

$totalLimit = 0;
$totalSpent = 0;
foreach ($rows as $r) {
    $totalLimit += (int) $r['limit_cents'];
    $totalSpent += (int) $r['spent'];
}
$uncategorised = (int) q(
    "SELECT COALESCE(SUM(amount_cents), 0) FROM transactions WHERE user_id = ? AND type = 'expense' AND category_id IS NULL AND substr(tx_date, 1, 7) = ?",
    [uid(), $month]
)->fetchColumn();
$totalSpent += $uncategorised;

$allCategories = categories();

render('budgets', compact('month', 'rows', 'totalLimit', 'totalSpent', 'uncategorised', 'allCategories'), 'Budgets');
