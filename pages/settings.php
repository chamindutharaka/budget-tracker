<?php
if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'theme') {
        set_theme((string) ($_POST['theme'] ?? ''));
        redirect(safe_return($_POST['return'] ?? null, '/more'));
    }
    if ($action === 'password') {
        $row = q('SELECT password_hash FROM users WHERE id = ?', [uid()])->fetch();
        $current = (string) ($_POST['current'] ?? '');
        $new     = (string) ($_POST['new'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');
        if (!password_verify($current, $row['password_hash'])) {
            flash('Your current password is not correct.', 'error');
        } elseif (strlen($new) < 8) {
            flash('The new password must be at least 8 characters.', 'error');
        } elseif ($new !== $confirm) {
            flash('The new passwords do not match.', 'error');
        } else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), uid()]);
            session_regenerate_id(true);
            flash('Password changed.');
        }
    } elseif ($action === 'currency') {
        $cur = mb_substr(trim((string) ($_POST['currency'] ?? '')), 0, 8);
        if ($cur === '') {
            flash('Enter a currency label, e.g. LKR, USD, Rs.', 'error');
        } else {
            q('UPDATE users SET currency = ? WHERE id = ?', [$cur, uid()]);
            flash('Currency updated.');
        }
    }
    redirect('/settings');
}

$stats = [
    'tasks'        => (int) q('SELECT COUNT(*) FROM tasks WHERE user_id = ?', [uid()])->fetchColumn(),
    'transactions' => (int) q('SELECT COUNT(*) FROM transactions WHERE user_id = ?', [uid()])->fetchColumn(),
    'data_dir'     => data_dir(),
    'in_app_dir'   => strpos(data_dir() . '/', ROOT . '/') === 0,
    'db_size'      => is_file(config('db_path')) ? filesize(config('db_path')) : 0,
];

render('settings', compact('stats'), 'Settings');
