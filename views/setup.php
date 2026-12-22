<div class="auth-head">
    <img src="<?= e(asset('icon.svg')) ?>" alt="" width="52" height="52">
    <div><h1><?= e(config('app_name')) ?></h1><p class="muted">Create your account. This page closes for good once an account exists.</p></div>
</div>
<?php if ($error): ?><p class="neg" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <label>Username <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" pattern="[A-Za-z0-9_.\-]{3,32}" required autofocus></label>
    <label><span>Password <span class="muted">(8+ characters)</span></span> <input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
    <label>Repeat password <input type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
    <button type="submit" class="btn btn-primary">Create account</button>
</form>
