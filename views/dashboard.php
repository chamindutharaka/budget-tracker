<?php
$net = (int) $totals['income'] - (int) $totals['expense'];
$hour = (int) date('G');
$return = '/';
$view = 'today';
$limit = (int) $budget['total'];
$used = $limit ? (int) $budget['spent'] / $limit * 100 : 0;
?>
<header class="head">
    <div>
        <h1><?= $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening') ?></h1>
        <p class="muted"><?= e(date('l, F j')) ?></p>
    </div>
</header>

<section class="sec">
    <div class="hero">
        <p class="label">Left in <?= e(date('F')) ?></p>
        <p class="big"><?= money_big($net) ?></p>
    </div>
    <div class="pair">
        <a class="fig" href="<?= e(url('/money?type=income')) ?>"><span>Money in</span><strong class="pos"><?= e(money((int) $totals['income'], false)) ?></strong></a>
        <a class="fig" href="<?= e(url('/money?type=expense')) ?>"><span>Money out</span><strong><?= e(money((int) $totals['expense'], false)) ?></strong></a>
    </div>
    <?php if ($limit): ?>
        <a class="card meter" href="<?= e(url('/budgets')) ?>">
            <span class="meter-top"><span class="t">Budget</span><span class="s"><?= $used > 100 ? e(money((int) $budget['spent'] - $limit)) . ' over' : e(money($limit - (int) $budget['spent'])) . ' left' ?></span></span>
            <span class="bar <?= $used > 100 ? 'over' : ($used >= 80 ? 'warn' : '') ?>"><span style="width:<?= round(min(100, $used), 1) ?>%"></span></span>
        </a>
    <?php endif; ?>
</section>

<?php if ($coming): ?>
    <section class="sec">
        <div class="sec-head"><h2>Coming up this week</h2></div>
        <?php include ROOT . '/views/_coming.php'; ?>
    </section>
<?php endif; ?>

<section class="sec">
    <div class="sec-head"><h2>Today's tasks</h2><a href="<?= e(url('/tasks')) ?>">See all</a></div>
    <?php if ($tasks): ?>
        <ul class="list"><?php foreach ($tasks as $task) { include ROOT . '/views/_task.php'; } ?></ul>
    <?php else: ?>
        <p class="empty"><?= $doneToday ? 'All done for today.' : 'Nothing to do today.' ?></p>
    <?php endif; ?>
</section>

<?php if ($accounts || $ridesProfit !== null || $bookings || $goals): ?>
    <section class="sec">
        <div class="sec-head"><h2>Your money elsewhere</h2></div>
        <div class="pair">
            <?php if ($accounts): ?>
                <a class="fig" href="<?= e(url('/accounts')) ?>"><span>You owe</span><strong><?= e(money($accTotals['owe'], false)) ?></strong></a>
                <a class="fig" href="<?= e(url('/accounts')) ?>"><span>Owed to you</span><strong><?= e(money($accTotals['owed'], false)) ?></strong></a>
            <?php endif; ?>
            <?php if ($goals): ?>
                <a class="fig" href="<?= e(url('/goals')) ?>"><span>Savings</span><strong><?= e(money(array_sum(array_column($goals, 'saved')), false)) ?></strong></a>
            <?php endif; ?>
            <?php if ($ridesProfit !== null): ?>
                <a class="fig" href="<?= e(url('/rides')) ?>"><span>Rides, <?= e(date('M')) ?></span><strong><?= e(money((int) $ridesProfit, false)) ?></strong></a>
            <?php endif; ?>
            <?php if ($bookings): ?>
                <a class="fig" href="<?= e(url('/camping')) ?>"><span>Camping, <?= e(date('M')) ?></span><strong><?= e(money($camp['profit'], false)) ?></strong></a>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="sec">
    <div class="sec-head"><h2>Recent</h2><a href="<?= e(url('/money')) ?>">See all</a></div>
    <?php if ($recent): $showDate = true; ?>
        <ul class="list"><?php foreach ($recent as $t) { $href = '/money?month=' . substr($t['tx_date'], 0, 7) . '&edit=' . (int) $t['id']; include ROOT . '/views/_tx.php'; } ?></ul>
    <?php else: ?>
        <p class="empty">Tap + to add your first expense or income.</p>
    <?php endif; ?>
</section>
