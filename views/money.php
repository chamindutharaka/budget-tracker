<?php
$net = (int) $totals['income'] - (int) $totals['expense'];
$here = '/money?month=' . $month;
$add = $_GET['add'] ?? null;
$catId = $editing ? (int) $editing['category_id'] : 0;
$dir = $editing ? $editing['type'] : ($add === 'income' ? 'income' : 'expense');
$trendMax = 1;
foreach ($trend as $t) { $trendMax = max($trendMax, $t['income'], $t['expense']); }
?>
<header class="head">
    <h1>Money</h1>
    <div class="head-start">
        <a class="round" href="<?= e(url('/search')) ?>" aria-label="Search"><?= icon('search') ?></a>
        <button type="button" class="round accent" data-sheet="tx-sheet" aria-label="Add income or expense"><?= icon('plus') ?></button>
    </div>
</header>
<?= month_nav('/money', $month) ?>

<section class="sec">
    <div class="hero">
        <p class="label"><?= $net >= 0 ? 'Left' : 'Overspent' ?> this month</p>
        <p class="big"><?= money_big(abs($net)) ?></p>
        <p class="sub"><?= e(money((int) $totals['income'], false)) ?> in, <?= e(money((int) $totals['expense'], false)) ?> out</p>
    </div>
</section>

<section class="sec">
    <nav class="seg" aria-label="Show">
        <?php foreach (['all' => 'All', 'expense' => 'Out', 'income' => 'In'] as $k => $label): ?>
            <a href="<?= e(url($here . '&type=' . $k)) ?>" class="<?= $filter === $k ? 'active' : '' ?>" <?= $filter === $k ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <?php foreach ($byDate as $date => $items): ?>
        <h2 class="day"><?= e(nice_date($date)) ?></h2>
        <ul class="list"><?php foreach ($items as $t) { $href = $here . '&edit=' . (int) $t['id']; include ROOT . '/views/_tx.php'; } ?></ul>
    <?php endforeach; ?>
    <?php if (!$byDate): ?><p class="empty">Nothing recorded for <?= e(month_label($month)) ?>.</p><?php endif; ?>
</section>

<section class="sec">
    <div class="sec-head"><h2>Last 6 months</h2><a href="<?= e(url('/budgets?month=' . $month)) ?>">Budgets</a></div>
    <div class="card">
        <div class="trend">
            <?php foreach ($trend as $m => $t): ?>
                <a class="<?= $m === $month ? 'active' : '' ?>" href="<?= e(url('/money?month=' . $m)) ?>" aria-label="<?= e(month_label($m)) ?>: <?= e(money($t['income'])) ?> in, <?= e(money($t['expense'])) ?> out">
                    <span class="trend-bars"><i style="height:<?= round($t['income'] / $trendMax * 100, 1) ?>%"></i><i style="height:<?= round($t['expense'] / $trendMax * 100, 1) ?>%"></i></span>
                    <?= e((new DateTime($m . '-01'))->format('M')) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <p class="key"><i></i><span>In</span><i></i><span>Out</span></p>
    </div>
</section>

<?php sheet_open('tx-sheet', $editing ? 'Edit entry' : 'Add money', $editing || $add, $editing || $add ? $here : ''); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
        <div class="picker">
            <div class="seg" role="radiogroup" aria-label="Type">
                <?php foreach (['expense' => 'Expense', 'income' => 'Income'] as $k => $label): ?>
                    <label><input type="radio" name="direction" value="<?= $k ?>" <?= $dir === $k ? 'checked' : '' ?>><span><?= $label ?></span></label>
                <?php endforeach; ?>
            </div>
            <label class="field">Amount
                <input type="text" class="amount" name="amount" inputmode="decimal" value="<?= $editing ? e(money_input((int) $editing['amount_cents'])) : '' ?>" placeholder="0" required autocomplete="off" <?= $editing ? '' : 'autofocus' ?>>
            </label>
            <?php foreach (['expense' => $expenseCats, 'income' => $incomeCats] as $k => $cats): ?>
                <div class="chips" data-for="<?= $k ?>" role="radiogroup" aria-label="Category">
                    <?php foreach ($cats as $c): ?>
                        <label><input type="radio" name="category_id" value="<?= (int) $c['id'] ?>" <?= $catId === (int) $c['id'] ? 'checked' : '' ?>><span><i style="background:<?= e($c['color']) ?>"></i><?= e($c['name']) ?></span></label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <p class="hint error" role="alert" hidden>Pick a category.</p>
        </div>
        <div class="two">
            <label>Date <input type="date" name="tx_date" value="<?= e($editing ? $editing['tx_date'] : $defaultDate) ?>" required></label>
            <label>Note <input type="text" name="note" value="<?= $editing ? e($editing['note']) : '' ?>" maxlength="200" placeholder="Optional"></label>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
        <?php if ($editing): ?><button type="submit" form="tx-delete" class="btn btn-danger">Delete entry</button><?php endif; ?>
    </form>
    <?php if ($editing): ?>
        <form method="post" action="<?= e(url($here)) ?>" id="tx-delete" data-confirm="Delete this entry?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        </form>
    <?php endif; ?>
<?php sheet_close(); ?>
