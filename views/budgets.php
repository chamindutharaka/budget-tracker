<?php
$here = '/budgets?month=' . $month;
$budgeted = array_filter($rows, fn($r) => (int) $r['limit_cents'] > 0);
$others = array_filter($rows, fn($r) => !(int) $r['limit_cents'] && (int) $r['spent'] > 0);
$usedSpent = array_sum(array_map(fn($r) => (int) $r['spent'], $budgeted));
$left = $totalLimit - $usedSpent;
usort($others, fn($a, $b) => (int) $b['spent'] <=> (int) $a['spent']);
?>
<header class="head"><h1>Budgets</h1><button type="button" class="link-btn" data-sheet="cat-sheet">Categories</button></header>
<?= month_nav('/budgets', $month) ?>

<?php if ($budgeted): ?>
    <div class="hero">
        <p class="label"><?= $left >= 0 ? 'Left to spend' : 'Over budget' ?></p>
        <p class="big"><?= money_big(abs($left)) ?></p>
        <p class="sub"><?= e(money($usedSpent, false)) ?> spent of <?= e(money($totalLimit, false)) ?></p>
    </div>
<?php endif; ?>

<section class="sec">
    <?php if ($budgeted): ?>
        <ul class="list">
            <?php foreach ($budgeted as $r): $spent = (int) $r['spent']; $limit = (int) $r['limit_cents']; $pct = $spent / $limit * 100; ?>
                <li><div class="meter">
                    <span class="meter-top"><span class="t"><?= e($r['name']) ?></span><span class="s <?= $pct > 100 ? 'neg' : '' ?>"><?= $spent > $limit ? e(money($spent - $limit, false)) . ' over' : e(money($limit - $spent, false)) . ' left' ?></span></span>
                    <span class="bar <?= $pct > 100 ? 'over' : ($pct >= 80 ? 'warn' : '') ?>"><span style="width:<?= round(min(100, $pct), 1) ?>%"></span></span>
                    <span class="s"><?= e(money($spent, false)) ?> of <?= e(money($limit, false)) ?></span>
                </div></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">Set a monthly limit for things like food or transport, and see how much is left.</p>
    <?php endif; ?>
    <button type="button" class="btn <?= $budgeted ? '' : 'btn-primary' ?> btn-block" data-sheet="limit-sheet"><?= $budgeted ? 'Change limits' : 'Set limits' ?></button>
</section>

<?php if ($others || $uncategorised): ?>
    <section class="sec">
        <div class="sec-head"><h2>Spending without a limit</h2></div>
        <ul class="list">
            <?php foreach ($others as $r): ?>
                <li><div class="row"><?= avatar($r['name'], $r['color']) ?><span class="row-main"><span class="t"><?= e($r['name']) ?></span></span><span class="amt"><?= e(money((int) $r['spent'], false)) ?></span></div></li>
            <?php endforeach; ?>
            <?php if ($uncategorised): ?><li><div class="row"><?= avatar('?', null) ?><span class="row-main"><span class="t">Uncategorised</span></span><span class="amt"><?= e(money($uncategorised, false)) ?></span></div></li><?php endif; ?>
        </ul>
    </section>
<?php endif; ?>

<?php sheet_open('limit-sheet', 'Monthly limits'); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_limits">
        <input type="hidden" name="month" value="<?= e($month) ?>">
        <p class="hint">Leave a box empty for no limit.</p>
        <?php foreach ($rows as $r): ?>
            <label class="limit"><span><?= e($r['name']) ?></span>
                <input type="text" inputmode="decimal" name="limit[<?= (int) $r['id'] ?>]" value="<?= (int) $r['limit_cents'] ? e(money_input((int) $r['limit_cents'])) : '' ?>" placeholder="No limit" autocomplete="off">
            </label>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary">Save limits</button>
        <button type="submit" form="copy-limits" class="btn">Copy last month's limits</button>
    </form>
    <form method="post" action="<?= e(url($here)) ?>" id="copy-limits">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="copy_previous">
        <input type="hidden" name="month" value="<?= e($month) ?>">
    </form>
<?php sheet_close(); ?>

<?php sheet_open('cat-sheet', 'Categories'); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_category">
        <input type="hidden" name="month" value="<?= e($month) ?>">
        <div class="seg">
            <label><input type="radio" name="type" value="expense" checked><span>Expense</span></label>
            <label><input type="radio" name="type" value="income"><span>Income</span></label>
        </div>
        <div class="with-btn">
            <input type="color" name="color" value="#3350e8" aria-label="Colour">
            <input type="text" name="name" placeholder="New category" maxlength="50" required aria-label="New category name">
            <button type="submit" class="btn btn-primary">Add</button>
        </div>
    </form>
    <?php foreach (['expense' => 'Expense', 'income' => 'Income'] as $type => $heading): ?>
        <h3 class="day" style="margin:1.2rem 0 .3rem"><?= $heading ?></h3>
        <?php foreach ($allCategories as $c): if ($c['type'] !== $type) { continue; } ?>
            <div class="cat-row">
                <form method="post" action="<?= e(url($here)) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rename_category">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <input type="hidden" name="month" value="<?= e($month) ?>">
                    <input type="color" name="color" value="<?= e($c['color']) ?>" aria-label="Colour of <?= e($c['name']) ?>">
                    <input type="text" name="name" value="<?= e($c['name']) ?>" maxlength="50" aria-label="Category name" required>
                    <button type="submit" class="round plain" aria-label="Save <?= e($c['name']) ?>"><?= icon('check') ?></button>
                </form>
                <form method="post" action="<?= e(url($here)) ?>" data-confirm="Delete “<?= e($c['name']) ?>”? Past entries stay, marked Uncategorised.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <input type="hidden" name="month" value="<?= e($month) ?>">
                    <button type="submit" class="round plain" aria-label="Delete <?= e($c['name']) ?>"><?= icon('trash') ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
<?php sheet_close(); ?>
