<?php
if (is_post()) {
    csrf_check();
    [$d, $err] = goal_input($_POST);
    if ($err) {
        flash($err, 'error');
        redirect('/goals?add=1');
    }
    q('INSERT INTO goals (name, target_cents, target_date, user_id) VALUES (?, ?, ?, ?)', array_merge($d, [uid()]));
    $id = (int) db()->lastInsertId();
    flash('Goal added.');
    redirect('/goal?id=' . $id);
}
$goals = load_goals();
render('goals', compact('goals'), 'Savings goals');
