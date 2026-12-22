<?php $user = current_user(); ?>
<header class="head"><h1>Settings</h1></header>

<section class="sec">
    <div class="sec-head"><h2>Light or dark</h2></div>
    <?php $return = '/settings'; include ROOT . '/views/_theme.php'; ?>
</section>

<section class="sec">
    <div class="sec-head"><h2>Your data</h2></div>
    <?php if ($stats['in_app_dir']): ?><p class="card neg">Your records are stored inside the app folder. A git deploy could delete them. Download a backup and move them to a planner-data folder before the next update.</p><?php endif; ?>
    <div class="card form">
        <a class="btn btn-primary" href="<?= e(url('/export?type=db')) ?>">Download full backup</a>
        <p class="hint">Stored in <code><?= e($stats['data_dir']) ?></code><?= $stats['in_app_dir'] ? ', inside the app folder.' : ', separate from the code, safe from git deploys.' ?> <?= (int) $stats['tasks'] ?> tasks, <?= (int) $stats['transactions'] ?> money entries, <?= e(number_format($stats['db_size'] / 1024)) ?> KB. To restore, upload a backup there as <code>app.db</code>.</p>
    </div>
    <ul class="list">
        <?php foreach (['transactions' => 'Money', 'tasks' => 'Tasks', 'accounts' => 'Loans and accounts', 'rides' => 'Rides', 'camping' => 'Camping', 'bills' => 'Bill payments', 'goals' => 'Savings'] as $type => $label): ?>
            <li><a class="row" href="<?= e(url('/export?type=' . $type)) ?>"><span class="row-main"><span class="t"><?= e($label) ?></span></span><span class="s">Excel file (CSV)</span><?= icon('down') ?></a></li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="sec">
    <div class="sec-head"><h2>Currency</h2></div>
    <form method="post" class="card with-btn">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="currency">
        <input type="text" name="currency" value="<?= e($user['currency']) ?>" maxlength="8" required aria-label="Currency label">
        <button type="submit" class="btn">Save</button>
    </form>
</section>

<section class="sec">
    <div class="sec-head"><h2>Password</h2></div>
    <form method="post" class="card form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <input type="text" name="username" value="<?= e($user['username']) ?>" autocomplete="username" hidden>
        <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
        <label>New password <input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
        <label>New password again <input type="password" name="confirm" minlength="8" autocomplete="new-password" required></label>
        <button type="submit" class="btn">Change password</button>
    </form>
</section>

<form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-block">Log out <?= e($user['username']) ?></button></form>
