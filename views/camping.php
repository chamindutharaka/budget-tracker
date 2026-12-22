<?php $here = '/camping?month=' . $month; $any = $upcoming || $unpaid || $past || $costs; ?>
<header class="head">
    <h1>Camping</h1>
    <button type="button" class="round accent" data-sheet="booking-sheet" aria-label="Add a booking"><?= icon('plus') ?></button>
</header>
<?= month_nav('/camping', $month) ?>

<section class="sec">
    <div class="hero">
        <p class="label"><?= $totals['profit'] >= 0 ? 'Profit' : 'Loss' ?> this month</p>
        <p class="big"><?= money_big(abs($totals['profit'])) ?></p>
        <p class="sub"><?= e(money($totals['received'], false)) ?> received, <?= e(money($totals['costs'], false)) ?> costs</p>
    </div>
    <?php if ($toCollect): ?><div class="fig"><span>Still to collect from customers</span><strong><?= e(money($toCollect)) ?></strong></div><?php endif; ?>
</section>

<?php if (!$any): ?><p class="empty">Add a booking with its dates and price. You'll see what's been paid, what's left to collect and your profit.</p><?php endif; ?>

<?php foreach ([['Upcoming', $upcoming], ['Finished, not fully paid', $unpaid], ['Finished in ' . month_label($month), $past]] as [$heading, $list]): if (!$list) { continue; } ?>
    <section class="sec">
        <div class="sec-head"><h2><?= e($heading) ?></h2></div>
        <?php include ROOT . '/views/_bookings.php'; ?>
    </section>
<?php endforeach; ?>

<section class="sec">
    <div class="sec-head"><h2>Business costs</h2><button type="button" class="link-btn" data-sheet="cost-sheet">Add cost</button></div>
    <?php if ($costs): ?>
        <ul class="list">
            <?php foreach ($costs as $c): ?>
                <li>
                    <div class="row"><span class="row-main"><span class="t"><?= e($c['label']) ?></span><span class="s"><?= e(nice_date($c['entry_date']) . ($c['note'] ? ' · ' . $c['note'] : '')) ?></span></span><span class="amt">−<?= e(money((int) $c['amount_cents'], false)) ?></span></div>
                    <form method="post" action="<?= e(url($here)) ?>" data-confirm="Delete this cost?<?= $c['transaction_id'] ? ' Its copy in Money will be deleted too.' : '' ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_entry">
                        <input type="hidden" name="entry_id" value="<?= (int) $c['id'] ?>">
                        <button type="submit" class="round plain" aria-label="Delete <?= e($c['label']) ?>"><?= icon('trash') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">New tents, repairs or ads that aren't for one booking.</p>
    <?php endif; ?>
</section>

<?php sheet_open('booking-sheet', 'New booking', isset($_GET['add']), isset($_GET['add']) ? '/camping' : ''); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_booking">
        <?php $b = null; include ROOT . '/views/_booking_form.php'; ?>
        <button type="submit" class="btn btn-primary">Save booking</button>
    </form>
<?php sheet_close(); ?>
<?php sheet_open('cost-sheet', 'Business cost'); $formKind = 'cost'; $formAction = $here; $defaultLabel = 'Gear'; include ROOT . '/views/_camp_entry_form.php'; sheet_close(); ?>
