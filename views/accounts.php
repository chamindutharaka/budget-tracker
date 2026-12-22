<div class="page-head">
    <div>
        <h1>Accounts</h1>
        <p class="muted">Loans, friends, gold pawning, credit cards, money lent and business investments</p>
    </div>
</div>

<section class="stats">
    <div class="stat">
        <span class="stat-label">You owe</span>
        <span class="stat-value neg"><?= e(money($totals['owe'])) ?></span>
        <?php if ($totals['interest_due']): ?><span class="stat-sub">+ <?= e(money($totals['interest_due'])) ?> est. pawn interest</span><?php endif; ?>
    </div>
    <div class="stat">
        <span class="stat-label">Owed to you</span>
        <span class="stat-value pos"><?= e(money($totals['owed'])) ?></span>
    </div>
    <div class="stat">
        <span class="stat-label">In business</span>
        <span class="stat-value"><?= e(money($totals['invested'])) ?></span>
        <?php if ($totals['value'] !== $totals['invested']): ?><span class="stat-sub">worth <?= e(money($totals['value'])) ?> now</span><?php endif; ?>
    </div>
    <div class="stat">
        <span class="stat-label">Net position</span>
        <span class="stat-value <?= $totals['net'] >= 0 ? 'pos' : 'neg' ?>"><?= e(money($totals['net'])) ?></span>
        <span class="stat-sub">owed to you + business − debts</span>
    </div>
</section>

<?php if ($dues): ?>
    <section class="card">
        <h2>Due in the next 30 days</h2>
        <?php include ROOT . '/views/_dues.php'; ?>
    </section>
<?php endif; ?>

<div class="acc-grid">
    <?php foreach (ACCOUNT_KINDS as $k => $info):
        $list = $groups[$k]['open'];
        if ($showClosed) { $list = array_merge($list, $groups[$k]['closed']); }
        $sum = 0;
        foreach ($groups[$k]['open'] as $a) { $sum += max(0, $a['balance']); }
    ?>
        <section class="card acc-kind acc-<?= e($k) ?>">
            <div class="card-head">
                <div>
                    <h2><?= e($info['plural']) ?></h2>
                    <p class="muted small"><?= e($info['hint']) ?></p>
                </div>
                <a class="btn btn-small" href="<?= e(url('/account?new=' . $k)) ?>">+ Add</a>
            </div>
            <?php if ($list): ?>
                <ul class="acc-list">
                    <?php foreach ($list as $a): ?>
                        <li class="<?= $a['is_closed'] ? 'is-closed' : '' ?>">
                            <a href="<?= e(url('/account?id=' . (int) $a['id'])) ?>">
                                <span class="tx-main">
                                    <span class="acc-name"><?= e($a['name']) ?><?php if ($a['party'] && $a['party'] !== $a['name']): ?> <span class="muted small">· <?= e($a['party']) ?></span><?php endif; ?></span>
                                    <?php $meta = account_meta($a); if ($meta): ?><span class="muted small <?= $a['next_due'] && $a['next_due'] < today() ? 'overdue' : '' ?>"><?= e($meta) ?></span><?php endif; ?>
                                </span>
                                <span class="amount <?= $info['side'] === 'owe' ? 'neg' : ($info['side'] === 'owed' ? 'pos' : '') ?>"><?= e(money(max(0, $a['balance']), false)) ?></span>
                            </a>
                            <?php if ($k === 'card' && $a['credit_limit_cents']): ?>
                                <?php $pct = max(0, $a['balance']) / (int) $a['credit_limit_cents'] * 100; ?>
                                <div class="bar-row <?= $pct >= 90 ? 'over' : ($pct >= 70 ? 'warn' : 'ok') ?>"><div class="bar"><span style="width: <?= round(min(100, $pct), 1) ?>%"></span></div></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($groups[$k]['open']) > 1): ?>
                    <p class="acc-total"><span class="muted">Total</span> <strong><?= e(money($sum)) ?></strong></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="empty small">Nothing here yet.</p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<?php if ($closedCount): ?>
    <p class="center">
        <a class="link" href="<?= e(url('/accounts' . ($showClosed ? '' : '?closed=1'))) ?>"><?= $showClosed ? 'Hide closed' : 'Show closed (' . (int) $closedCount . ')' ?></a>
    </p>
<?php endif; ?>
