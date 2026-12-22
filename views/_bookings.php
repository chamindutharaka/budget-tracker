<?php /** List of bookings. Needs $list. */ ?>
<ul class="list">
    <?php foreach ($list as $b): $day = new DateTime($b['start_date']); ?>
        <li class="<?= $b['is_cancelled'] ? 'is-off' : '' ?>"><a class="row" href="<?= e(url('/camp?id=' . (int) $b['id'])) ?>">
            <?= avatar($b['customer'], '#15803d') ?>
            <span class="row-main"><span class="t"><?= e($b['customer']) ?></span><span class="s"><?= e(camp_dates($b) . ($b['package'] ? ' · ' . $b['package'] : '')) ?></span></span>
            <span class="row-end">
                <?php if ($b['due']): ?>
                    <span class="amt"><?= e(money($b['due'], false)) ?></span><span class="s">to collect</span>
                <?php else: ?>
                    <span class="amt"><?= e(money($b['profit'], false)) ?></span><span class="s"><?= $b['is_cancelled'] ? 'cancelled' : 'profit' ?></span>
                <?php endif; ?>
            </span>
        </a></li>
    <?php endforeach; ?>
</ul>
