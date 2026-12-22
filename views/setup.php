<section class="auth-card">
    <img src="<?= e(url('/assets/icon.svg')) ?>" alt="" width="48" height="48">
    <h1>Welcome to <?= e(config('app_name')) ?></h1>
    <p class="muted">Create your account. This page closes for good once an account exists.</p>
    <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack-form">
        <?= csrf_field() ?>
        <label>Username <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" pattern="[A-Za-z0-9_.\-]{3,32}" required autofocus></label>
        <label><span>Password <span class="muted">(8+ characters)</span></span> <input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
        <label>Repeat password <input type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
        <button type="submit" class="btn btn-primary btn-block">Create account</button>
    </form>
</section>
