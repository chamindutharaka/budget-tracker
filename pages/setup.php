<?php
// First-run account creation. Locks itself once a user exists.
if (user_count() > 0) {
    redirect('/login');
}

$error = null;
$username = '';

if (is_post()) {
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password2'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_.\-]{3,32}$/', $username)) {
        $error = 'Username must be 3–32 characters: letters, numbers, dot, dash or underscore.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        db()->beginTransaction();
        q('INSERT INTO users (username, password_hash, currency) VALUES (?, ?, ?)', [
            $username, password_hash($password, PASSWORD_DEFAULT), config('currency') ?: 'LKR',
        ]);
        $id = (int) db()->lastInsertId();
        seed_categories($id);
        db()->commit();
        login_user($id);
        flash('Welcome! Your planner is ready.');
        redirect('/');
    }
}

render('setup', compact('error', 'username'), 'Set up', false);
