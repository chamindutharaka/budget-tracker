<div class="auth-head">
    <img src="<?= e(asset('icon.svg')) ?>" alt="" width="52" height="52">
    <div><h1><?= e(config('app_name')) ?></h1><p class="muted">Log in to continue</p></div>
</div>
<?php if ($error): ?><p class="neg" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <label>Username <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" required autofocus></label>
    <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
    <button type="submit" class="btn btn-primary">Log in</button>
</form>
