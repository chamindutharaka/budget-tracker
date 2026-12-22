<?php $g = $goal; $here = '/goal?id=' . (int) $g['id']; ?>
<header class="head">
    <div class="head-start">
        <a class="round" href="<?= e(url('/goals')) ?>" aria-label="Back to savings goals"><?= icon('back') ?></a>
        <h1><?= e($g['name']) ?></h1>
    </div>
    <button type="button" class="link-btn" data-sheet="goal-sheet">Edit</button>
</header>

<section class="sec">
    <div class="hero">
        <p class="label"><?= $g['left'] ? 'Saved' : 'Goal reached' ?></p>
        <p class="big"><?= money_big($g['saved']) ?></p>
    </div>
    <div class="bar"><span style="width:<?= round($g['pct'], 1) ?>%"></span></div>
    <div class="actions">
        <button type="button" class="btn btn-primary" data-sheet="add-sheet">Add money</button>
        <button type="button" class="btn" data-sheet="take-sheet">Take out</button>
    </div>
</section>

<section class="card">
    <dl class="facts">
        <div><dt>Target</dt><dd><?= e(money((int) $g['target_cents'], false)) ?></dd></div>
        <?php if ($g['left']): ?><div><dt>To go</dt><dd><?= e(money($g['left'], false)) ?></dd></div><?php endif; ?>
        <?php if ($g['target_date']): ?><div><dt>By</dt><dd class="<?= $g['left'] && $g['target_date'] < today() ? 'neg' : '' ?>"><?= e(date('M j, Y', strtotime($g['target_date']))) ?></dd></div><?php endif; ?>
        <?php if ($g['monthly']): ?><div><dt>Put aside each month</dt><dd>about <?= e(money((int) (ceil(min($g['monthly'], $g['left']) / 100) * 100), false)) ?></dd></div><?php endif; ?>
    </dl>
</section>

<section class="sec">
    <div class="sec-head"><h2>History</h2></div>
    <?php if ($entries): ?>
        <ul class="list">
            <?php foreach ($entries as $en): $label = $en['kind'] === 'add' ? 'Added' : 'Taken out'; ?>
                <li>
                    <div class="row"><span class="row-main"><span class="t"><?= $label ?></span><span class="s"><?= e(nice_date($en['entry_date']) . ($en['note'] ? ' · ' . $en['note'] : '')) ?></span></span><span class="amt <?= $en['kind'] === 'add' ? 'pos' : '' ?>"><?= $en['kind'] === 'add' ? '+' : '−' ?><?= e(money((int) $en['amount_cents'], false)) ?></span></div>
                    <form method="post" action="<?= e(url($here)) ?>" data-confirm="Delete this entry?<?= $en['transaction_id'] ? ' Its copy in Money will be deleted too.' : '' ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_entry">
                        <input type="hidden" name="entry_id" value="<?= (int) $en['id'] ?>">
                        <button type="submit" class="round plain" aria-label="Delete: <?= $label ?>"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">Nothing saved yet.</p>
    <?php endif; ?>
</section>

<form method="post" action="<?= e(url($here)) ?>" data-confirm="Delete “<?= e($g['name']) ?>” and its history? Copies in Money stay there.">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <button type="submit" class="btn btn-danger btn-block">Delete goal</button>
</form>

<?php foreach (['add' => 'Add money', 'take' => 'Take out'] as $kind => $title): sheet_open($kind . '-sheet', $title); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_entry">
        <input type="hidden" name="kind" value="<?= $kind ?>">
        <label>Amount <input type="text" class="amount" name="amount" inputmode="decimal" placeholder="0" required autocomplete="off" autofocus></label>
        <div class="two">
            <label>Date <input type="date" name="entry_date" value="<?= e(today()) ?>" required></label>
            <label>Note <input type="text" name="note" maxlength="200" placeholder="Optional"></label>
        </div>
        <label class="check"><input type="checkbox" name="to_money" value="1" checked><span><?= $kind === 'add' ? "Take it off what's left this month" : "Add it back to what's left this month" ?></span></label>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
<?php sheet_close(); endforeach; ?>

<?php sheet_open('goal-sheet', 'Edit goal'); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="update"><?php include ROOT . '/views/_goal_form.php'; ?></form>
<?php sheet_close(); ?>
