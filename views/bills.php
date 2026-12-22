<?php
$b = $editing;
$open = $editing || isset($_GET['add']);
$dir = $b['type'] ?? 'expense';
$payLabel = fn(string $type) => $type === 'income' ? 'Received' : 'Paid';
?>
<header class="head">
    <h1>Bills</h1>
    <button type="button" class="round accent" data-sheet="bill-sheet" aria-label="Add a bill"><?= icon('plus') ?></button>
</header>

<?php if ($bills): ?>
    <div class="hero">
        <p class="label">Still to pay in <?= e(date('F')) ?></p>
        <p class="big"><?= money_big($left['expense']) ?></p>
        <?php if ($left['income']): ?><p class="sub"><?= e(money($left['income'], false)) ?> still to come in</p><?php endif; ?>
    </div>
    <ul class="list">
        <?php foreach ($bills as $x): $late = $x['next_due'] < today(); ?>
            <li>
                <a class="row" href="<?= e(url('/bills?edit=' . (int) $x['id'])) ?>">
                    <span class="row-main">
                        <span class="t"><?= e($x['name']) ?></span>
                        <span class="s <?= $late ? 'neg' : '' ?>"><?= $late ? 'Late since ' . e(date('M j', strtotime($x['next_due']))) : e(nice_date($x['next_due'])) ?></span>
                    </span>
                    <span class="amt <?= $x['type'] === 'income' ? 'pos' : '' ?>"><?= e(money((int) $x['amount_cents'], false)) ?></span>
                </a>
                <a class="btn btn-sm" href="<?= e(url('/bills?pay=' . (int) $x['id'])) ?>" aria-label="<?= $payLabel($x['type']) ?>: <?= e($x['name']) ?>"><?= $payLabel($x['type']) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="empty">Add things that repeat, like rent, electricity, phone or salary. They show on Home a week before, and one tap records them in Money. Loan and card payments stay in Loans &amp; accounts.</p>
<?php endif; ?>

<?php if ($payments): ?>
    <section class="sec">
        <div class="sec-head"><h2>Recorded</h2></div>
        <ul class="list">
            <?php foreach ($payments as $p): ?>
                <li>
                    <div class="row"><span class="row-main"><span class="t"><?= e($p['name']) ?></span><span class="s"><?= e(nice_date($p['paid_date'])) ?></span></span><span class="amt <?= $p['type'] === 'income' ? 'pos' : '' ?>"><?= e(money((int) $p['amount_cents'], false)) ?></span></div>
                    <form method="post" action="<?= e(url('/bills')) ?>" data-confirm="Remove this payment? Its entry in Money will be deleted too.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="undo">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="round plain" aria-label="Remove payment: <?= e($p['name']) ?>"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php if ($paying): ?>
    <?php sheet_open('pay-sheet', $paying['name'], true, '/bills'); ?>
        <form method="post" action="<?= e(url('/bills')) ?>" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="pay">
            <input type="hidden" name="id" value="<?= (int) $paying['id'] ?>">
            <input type="hidden" name="due" value="<?= e($paying['next_due']) ?>">
            <label>Amount <input type="text" class="amount" name="amount" inputmode="decimal" value="<?= e(money_input((int) $paying['amount_cents'])) ?>" required autocomplete="off"></label>
            <label>Date <input type="date" name="paid_date" value="<?= e(today()) ?>" required></label>
            <button type="submit" class="btn btn-primary">Mark as <?= strtolower($payLabel($paying['type'])) ?></button>
            <p class="hint">Due <?= e(nice_date($paying['next_due'])) ?>. This adds it to Money and moves it to the next date.</p>
        </form>
    <?php sheet_close(); ?>
<?php endif; ?>

<?php sheet_open('bill-sheet', $b ? 'Edit bill' : 'New bill', $open, $open ? '/bills' : ''); ?>
    <form method="post" action="<?= e(url('/bills')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $b ? 'update' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $b ? (int) $b['id'] : 0 ?>">
        <label>Name <input type="text" name="name" value="<?= $b ? e($b['name']) : '' ?>" maxlength="80" placeholder="e.g. Electricity" required autocomplete="off" <?= $b ? '' : 'autofocus' ?>></label>
        <label>Usual amount <input type="text" class="amount" name="amount" inputmode="decimal" value="<?= $b ? e(money_input((int) $b['amount_cents'])) : '' ?>" placeholder="0" required autocomplete="off"></label>
        <div class="two">
            <label>Next date <input type="date" name="next_due" value="<?= e($b ? $b['next_due'] : today()) ?>" required></label>
            <label>Repeats
                <select name="repeats"><?php foreach (BILL_REPEATS as $k => $label): ?><option value="<?= $k ?>" <?= ($b['repeats'] ?? 'monthly') === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select>
            </label>
        </div>
        <div class="picker">
            <div class="seg" role="radiogroup" aria-label="Type">
                <?php foreach (['expense' => 'I pay', 'income' => 'I receive'] as $k => $label): ?>
                    <label><input type="radio" name="direction" value="<?= $k ?>" <?= $dir === $k ? 'checked' : '' ?>><span><?= $label ?></span></label>
                <?php endforeach; ?>
            </div>
            <?php foreach ($cats as $k => $list): ?>
                <div class="chips" data-for="<?= $k ?>" role="radiogroup" aria-label="Category">
                    <?php foreach ($list as $c): ?>
                        <label><input type="radio" name="category_id" value="<?= (int) $c['id'] ?>" <?= $b && (int) $b['category_id'] === (int) $c['id'] ? 'checked' : '' ?>><span><i style="background:<?= e($c['color']) ?>"></i><?= e($c['name']) ?></span></label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <p class="hint error" role="alert" hidden>Pick a category.</p>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
        <?php if ($b): ?><button type="submit" form="bill-delete" class="btn btn-danger">Delete bill</button><?php endif; ?>
    </form>
    <?php if ($b): ?>
        <form method="post" action="<?= e(url('/bills')) ?>" id="bill-delete" data-confirm="Delete “<?= e($b['name']) ?>”? Payments already in Money stay there.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
        </form>
    <?php endif; ?>
<?php sheet_close(); ?>
