<?php
/** One money entry. Needs $t and $href; $showDate adds the date. */
$name = $t['category'] ?? 'Uncategorised';
$sub = array_filter([$t['note'], !empty($showDate) ? nice_date($t['tx_date']) : null]);
?>
<li><a class="row" href="<?= e(url($href)) ?>">
    <?= avatar($name, $t['color']) ?>
    <span class="row-main">
        <span class="t"><?= e($name) ?></span>
        <?php if ($sub): ?><span class="s"><?= e(implode(' · ', $sub)) ?></span><?php endif; ?>
    </span>
    <span class="amt <?= $t['type'] === 'income' ? 'pos' : '' ?>"><?= $t['type'] === 'income' ? '+' : '−' ?><?= e(money((int) $t['amount_cents'], false)) ?></span>
</a></li>
