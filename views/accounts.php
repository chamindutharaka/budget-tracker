<header class="head">
    <h1>Loans &amp; accounts</h1>
    <button type="button" class="round accent" data-sheet="kind-sheet" aria-label="Add a loan, card or investment"><?= icon('plus') ?></button>
</header>

<?php if ($accounts): ?>
    <section class="sec">
        <div class="hero">
            <p class="label">You owe</p>
            <p class="big"><?= money_big($totals['owe']) ?></p>
            <?php if ($totals['interest_due']): ?><p class="sub">plus about <?= e(money($totals['interest_due'])) ?> pawn interest</p><?php endif; ?>
        </div>
        <div class="pair">
            <div class="fig"><span>Owed to you</span><strong><?= e(money($totals['owed'], false)) ?></strong></div>
            <div class="fig"><span>In business</span><strong><?= e(money($totals['value'], false)) ?></strong></div>
        </div>
    </section>
<?php else: ?>
    <p class="empty">Keep track of bank loans, money from friends, pawned gold, credit cards, money you lent and business investments. Tap + to add one.</p>
<?php endif; ?>

<?php if ($dues): $coming = coming_up($dues, [], 0); ?>
    <section class="sec">
        <div class="sec-head"><h2>Due in the next 30 days</h2></div>
        <?php include ROOT . '/views/_coming.php'; ?>
    </section>
<?php endif; ?>

<?php foreach (ACCOUNT_KINDS as $k => $info):
    $list = $showClosed ? array_merge($groups[$k]['open'], $groups[$k]['closed']) : $groups[$k]['open'];
    if (!$list) { continue; }
?>
    <section class="sec">
        <div class="sec-head"><h2><?= e($info['plural']) ?></h2><a href="<?= e(url('/account?new=' . $k)) ?>" aria-label="Add: <?= e($info['label']) ?>">Add</a></div>
        <ul class="list">
            <?php foreach ($list as $a): $meta = account_meta($a); ?>
                <li class="<?= $a['is_closed'] ? 'is-off' : '' ?>"><a class="row" href="<?= e(url('/account?id=' . (int) $a['id'])) ?>">
                    <?= avatar($a['name'], ['loan' => '#dc2626', 'friend' => '#ea580c', 'pawn' => '#c08a00', 'card' => '#db2777', 'lent' => '#7c3aed', 'investment' => '#0369a1'][$k] ?? null) ?>
                    <span class="row-main">
                        <span class="t"><?= e($a['name']) ?></span>
                        <?php if ($meta): ?><span class="s <?= $a['next_due'] && $a['next_due'] < today() ? 'neg' : '' ?>"><?= e($meta) ?></span><?php endif; ?>
                    </span>
                    <span class="amt"><?= e(money(max(0, $a['balance']), false)) ?></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>

<?php if ($closedCount): ?>
    <a class="btn btn-block" href="<?= e(url('/accounts' . ($showClosed ? '' : '?closed=1'))) ?>"><?= $showClosed ? 'Hide settled' : 'Show settled (' . (int) $closedCount . ')' ?></a>
<?php endif; ?>

<?php sheet_open('kind-sheet', 'What do you want to track?', isset($_GET['add']), isset($_GET['add']) ? '/accounts' : ''); ?>
    <ul>
        <?php foreach (ACCOUNT_KINDS as $k => $info): ?>
            <li><a class="row" style="padding-inline:0" href="<?= e(url('/account?new=' . $k)) ?>">
                <span class="row-main"><span class="t"><?= e($info['label']) ?></span><span class="s wrap"><?= e($info['hint']) ?></span></span><?= icon('next') ?>
            </a></li>
        <?php endforeach; ?>
    </ul>
<?php sheet_close(); ?>
