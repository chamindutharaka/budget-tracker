<?php $user = current_user(); ?>
<div class="page-head">
    <h1>Settings</h1>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Account</h2>
        <p class="muted">Signed in as <strong><?= e($user['username']) ?></strong></p>

        <form method="post" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="currency">
            <label>Currency label
                <span class="inline-form">
                    <input type="text" name="currency" value="<?= e($user['currency']) ?>" maxlength="8" required>
                    <button type="submit" class="btn">Save</button>
                </span>
            </label>
        </form>

        <h3 class="sub-head">Change password</h3>
        <form method="post" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
            <label>New password <input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
            <label>Repeat new password <input type="password" name="confirm" minlength="8" autocomplete="new-password" required></label>
            <button type="submit" class="btn btn-primary">Change password</button>
        </form>
    </section>

    <section class="card">
        <h2>Your data</h2>
        <p class="muted"><?= (int) $stats['tasks'] ?> tasks · <?= (int) $stats['transactions'] ?> money entries · database <?= e(number_format($stats['db_size'] / 1024, 1)) ?> KB</p>
        <p class="muted small">Stored in <code><?= e($stats['data_dir']) ?></code><?= $stats['in_app_dir'] ? ' — inside the app folder. Move it out before using git deploys on Hostinger (see README).' : ' — separate from the code, safe from git deploys.' ?></p>
        <div class="btn-col">
            <a class="btn" href="<?= e(url('/export?type=transactions')) ?>">Download money entries (CSV)</a>
            <a class="btn" href="<?= e(url('/export?type=tasks')) ?>">Download tasks (CSV)</a>
            <a class="btn" href="<?= e(url('/export?type=accounts')) ?>">Download loans, cards &amp; investments (CSV)</a>
            <a class="btn" href="<?= e(url('/export?type=rides')) ?>">Download rides (CSV)</a>
            <a class="btn" href="<?= e(url('/export?type=db')) ?>">Download full backup (.db)</a>
        </div>
        <p class="muted small">CSV files open in Excel or Google Sheets. The .db backup can be uploaded back as <code>app.db</code> in that folder to restore everything.</p>
    </section>
</div>
