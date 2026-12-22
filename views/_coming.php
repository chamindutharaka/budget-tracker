<?php /** Payments due and camps starting. Needs $coming. */ ?>
<ul class="list">
    <?php foreach ($coming as $c): ?>
        <li><a class="row" href="<?= e(url($c['href'])) ?>">
            <span class="row-main">
                <span class="t"><?= e($c['title']) ?></span>
                <span class="s"><?= e($c['what']) ?></span>
            </span>
            <span class="row-end">
                <?php if ($c['amount']): ?><span class="amt <?= $c['in'] ? 'pos' : '' ?>"><?= e(money($c['amount'], false)) ?></span><?php endif; ?>
                <span class="s <?= $c['overdue'] ? 'neg' : '' ?>"><?= $c['overdue'] ? 'Late since ' . e(date('M j', strtotime($c['date']))) : e(nice_date($c['date'])) ?></span>
            </span>
        </a></li>
    <?php endforeach; ?>
</ul>
