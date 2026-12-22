<?php $b = $booking; $here = '/camp?id=' . (int) $b['id']; ?>
<header class="head">
    <div class="head-start">
        <a class="round" href="<?= e(url('/camping')) ?>" aria-label="Back to camping"><?= icon('back') ?></a>
        <div><h1><?= e($b['customer']) ?></h1><p class="muted small"><?= e(camp_dates($b)) ?><?= $b['is_cancelled'] ? ' · Cancelled' : '' ?></p></div>
    </div>
    <button type="button" class="link-btn" data-sheet="booking-sheet">Edit</button>
</header>

<section class="sec">
    <div class="hero">
        <p class="label"><?= $b['due'] ? 'Left to collect' : ($b['is_cancelled'] ? 'Kept after cancelling' : 'Fully paid, your profit') ?></p>
        <p class="big"><?= money_big($b['due'] ?: $b['profit']) ?></p>
    </div>
    <div class="actions">
        <button type="button" class="btn <?= $b['due'] ? 'btn-primary' : '' ?>" data-sheet="payment-sheet">Add payment</button>
        <button type="button" class="btn" data-sheet="cost-sheet">Add cost</button>
    </div>
</section>

<section class="card">
    <dl class="facts">
        <div><dt>Price</dt><dd><?= e(money((int) $b['price_cents'], false)) ?></dd></div>
        <div><dt>Received</dt><dd><?= e(money($b['received'], false)) ?></dd></div>
        <div><dt>Costs</dt><dd><?= e(money($b['costs'], false)) ?></dd></div>
        <?php if ($b['due']): ?><div><dt>Profit once paid</dt><dd class="<?= $b['profit'] < 0 ? 'neg' : '' ?>"><?= e(money($b['profit'], false)) ?></dd></div><?php endif; ?>
        <?php if ($b['package']): ?><div><dt>Trip or gear</dt><dd><?= e($b['package']) ?></dd></div><?php endif; ?>
        <?php if ($b['people']): ?><div><dt>People</dt><dd><?= (int) $b['people'] ?></dd></div><?php endif; ?>
        <?php if ($b['phone']): ?><div><dt>Phone</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $b['phone'])) ?>"><?= e($b['phone']) ?></a></dd></div><?php endif; ?>
        <?php if ($b['note']): ?><div><dt>Notes</dt><dd><?= nl2br(e($b['note'])) ?></dd></div><?php endif; ?>
    </dl>
</section>

<section class="sec">
    <div class="sec-head"><h2>Payments and costs</h2></div>
    <?php if ($entries): ?>
        <ul class="list">
            <?php foreach ($entries as $en): $in = $en['kind'] === 'payment'; ?>
                <li>
                    <div class="row"><span class="row-main"><span class="t"><?= e($en['label']) ?></span><span class="s"><?= e(nice_date($en['entry_date']) . ($en['note'] ? ' · ' . $en['note'] : '')) ?></span></span><span class="amt <?= $in ? 'pos' : '' ?>"><?= $in ? '+' : '−' ?><?= e(money((int) $en['amount_cents'], false)) ?></span></div>
                    <form method="post" action="<?= e(url($here)) ?>" data-confirm="Delete this entry?<?= $en['transaction_id'] ? ' Its copy in Money will be deleted too.' : '' ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_entry">
                        <input type="hidden" name="entry_id" value="<?= (int) $en['id'] ?>">
                        <button type="submit" class="round plain" aria-label="Delete <?= e($en['label']) ?>"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">Nothing yet.</p>
    <?php endif; ?>
</section>

<section class="actions">
    <form method="post" action="<?= e(url($here)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $b['is_cancelled'] ? 'restore' : 'cancel' ?>">
        <button type="submit" class="btn"><?= $b['is_cancelled'] ? 'Restore booking' : 'Cancel booking' ?></button>
    </form>
    <form method="post" action="<?= e(url($here)) ?>" data-confirm="Delete this booking, its payments and costs? Their copies in Money will be deleted too.">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="btn btn-danger">Delete</button>
    </form>
</section>

<?php sheet_open('booking-sheet', 'Edit booking'); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <?php include ROOT . '/views/_booking_form.php'; ?>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
<?php sheet_close(); ?>
<?php sheet_open('payment-sheet', 'Payment received'); $formKind = 'payment'; $formAction = $here; $amount = $b['due'] ? money_input($b['due']) : ''; $defaultLabel = $b['received'] ? 'Balance' : 'Advance'; include ROOT . '/views/_camp_entry_form.php'; sheet_close(); ?>
<?php sheet_open('cost-sheet', 'Cost for this booking'); $formKind = 'cost'; $amount = ''; $defaultLabel = 'Food'; include ROOT . '/views/_camp_entry_form.php'; sheet_close(); ?>
