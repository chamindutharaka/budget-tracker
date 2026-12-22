<?php
$goal = load_goals((int) ($_GET['id'] ?? 0) ?: -1)[0] ?? null;
if (!$goal) {
    not_found();
}
if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $err = null;
    if ($action === 'update') {
        [$d, $err] = goal_input($_POST);
        if (!$err) {
            q('UPDATE goals SET name = ?, target_cents = ?, target_date = ? WHERE id = ?', array_merge($d, [$goal['id']]));
            flash('Goal saved.');
        }
    } elseif ($action === 'add_entry') {
        $err = add_goal_entry($goal, $_POST);
        if (!$err) {
            flash('Saved.');
        }
    } elseif ($action === 'delete_entry') {
        $en = q('SELECT * FROM goal_entries WHERE id = ? AND goal_id = ?', [(int) ($_POST['entry_id'] ?? 0), $goal['id']])->fetch();
        if ($en && $en['kind'] === 'add' && $en['amount_cents'] > $goal['saved']) {
            $err = 'Delete the money taken out first.';
        } elseif ($en) {
            db()->beginTransaction();
            q('DELETE FROM goal_entries WHERE id = ?', [$en['id']]);
            if ($en['transaction_id']) {
                q('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$en['transaction_id'], uid()]);
            }
            db()->commit();
            flash('Entry deleted.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM goals WHERE id = ?', [$goal['id']]);
        flash('Goal deleted.');
        redirect('/goals');
    }
    if ($err) {
        flash($err, 'error');
    }
    redirect('/goal?id=' . (int) $goal['id']);
}
$entries = q('SELECT * FROM goal_entries WHERE goal_id = ? ORDER BY entry_date DESC, id DESC', [$goal['id']])->fetchAll();
render('goal', compact('goal', 'entries'), $goal['name']);
