<?php /** Upcoming / overdue payments list. Needs $dues. */ ?>
<ul class="tx-list dues">
    <?php foreach ($dues as $d): $a = $d['account']; ?>
        <li>
            <span class="due-date <?= $d['overdue'] ? 'overdue' : '' ?>"><?= e($d['overdue'] ? 'Overdue' : nice_date($d['date'])) ?></span>
            <a class="tx-main" href="<?= e(url('/account?id=' . (int) $a['id'])) ?>">
                <span><?= e($a['name']) ?></span>
                <span class="muted small"><?= e($d['what']) ?><?= $d['overdue'] ? ' · was due ' . e(nice_date($d['date'])) : '' ?></span>
            </a>
            <?php if ($d['amount']): ?>
                <span class="amount <?= $a['side'] === 'owed' ? 'pos' : 'neg' ?>"><?= e(money((int) $d['amount'], false)) ?></span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
