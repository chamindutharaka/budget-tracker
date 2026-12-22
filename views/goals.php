<header class="head">
    <h1>Savings goals</h1>
    <button type="button" class="round accent" data-sheet="goal-sheet" aria-label="Add a goal"><?= icon('plus') ?></button>
</header>

<?php if ($goals): ?>
    <div class="hero">
        <p class="label">Saved so far</p>
        <p class="big"><?= money_big(array_sum(array_column($goals, 'saved'))) ?></p>
    </div>
    <ul class="list">
        <?php foreach ($goals as $x): ?>
            <li><a class="meter" href="<?= e(url('/goal?id=' . (int) $x['id'])) ?>">
                <span class="meter-top"><span class="t"><?= e($x['name']) ?></span><span class="s"><?= $x['left'] ? e(money($x['left'], false)) . ' to go' : 'Reached' ?></span></span>
                <span class="bar"><span style="width:<?= round($x['pct'], 1) ?>%"></span></span>
                <span class="s"><?= e(money($x['saved'], false)) ?> of <?= e(money((int) $x['target_cents'], false)) ?><?= $x['target_date'] ? ' · by ' . e(date('M j, Y', strtotime($x['target_date']))) : '' ?></span>
            </a></li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="empty">Pick something to save for and how much. You'll see how far you've got and how much to put aside each month.</p>
<?php endif; ?>

<?php sheet_open('goal-sheet', 'New goal', isset($_GET['add']), isset($_GET['add']) ? '/goals' : ''); ?>
    <form method="post" action="<?= e(url('/goals')) ?>" class="form"><?= csrf_field() ?><?php $g = null; include ROOT . '/views/_goal_form.php'; ?></form>
<?php sheet_close(); ?>
