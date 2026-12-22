<?php
if (user_count() === 0) {
    redirect('/setup');
}
if (current_user()) {
    redirect('/');
}

$error = null;
$username = '';

if (is_post()) {
    csrf_check();
    $ip = client_ip();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (too_many_attempts($ip)) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $row = q('SELECT id, password_hash FROM users WHERE username = ?', [$username])->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            clear_attempts($ip);
            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
            }
            login_user((int) $row['id']);
            redirect('/');
        }
        record_attempt($ip);
        $error = 'Wrong username or password.';
    }
}

render('login', compact('error', 'username'), 'Log in', false);
