<section class="auth-card">
    <img src="<?= e(url('/assets/icon.svg')) ?>" alt="" width="48" height="48">
    <h1><?= e(config('app_name')) ?></h1>
    <p class="muted">Log in to continue</p>
    <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack-form">
        <?= csrf_field() ?>
        <label>Username <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" required autofocus></label>
        <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
    </form>
</section>
