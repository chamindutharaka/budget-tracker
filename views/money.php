<?php
$net = (int) $totals['income'] - (int) $totals['expense'];
$f = $editing
    ? ['id' => $editing['id'], 'amount' => money_input((int) $editing['amount_cents']), 'category_id' => $editing['category_id'], 'note' => $editing['note'], 'tx_date' => $editing['tx_date']]
    : ['id' => 0, 'amount' => '', 'category_id' => null, 'note' => '', 'tx_date' => $defaultDate];
$trendMax = 1;
foreach ($trend as $t) {
    $trendMax = max($trendMax, $t['income'], $t['expense']);
}
$isCurrent = $month === date('Y-m');
?>
<div class="page-head">
    <h1>Money</h1>
    <nav class="month-nav" aria-label="Month">
        <a class="btn btn-small" href="<?= e(url('/money?month=' . shift_month($month, -1))) ?>" aria-label="Previous month">‹</a>
        <strong><?= e(month_label($month)) ?></strong>
        <a class="btn btn-small" href="<?= e(url('/money?month=' . shift_month($month, 1))) ?>" aria-label="Next month">›</a>
        <?php if (!$isCurrent): ?><a class="link small" href="<?= e(url('/money')) ?>">This month</a><?php endif; ?>
    </nav>
</div>

<section class="stats stats-3">
    <div class="stat"><span class="stat-label">Income</span><span class="stat-value pos"><?= e(money((int) $totals['income'])) ?></span></div>
    <div class="stat"><span class="stat-label">Expenses</span><span class="stat-value neg"><?= e(money((int) $totals['expense'])) ?></span></div>
    <div class="stat"><span class="stat-label">Balance</span><span class="stat-value <?= $net >= 0 ? 'pos' : 'neg' ?>"><?= e(money($net)) ?></span></div>
</section>

<div class="grid-2 money-layout">
    <div>
        <section class="card" id="tx-form">
            <h2><?= $editing ? 'Edit entry' : 'Add income or expense' ?></h2>
            <form method="post" action="<?= e(url('/money?month=' . $month)) ?>" class="stack-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
                <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                <div class="form-row">
                    <label>Amount
                        <input type="text" name="amount" inputmode="decimal" value="<?= e($f['amount']) ?>" placeholder="0.00" required autocomplete="off" <?= $editing ? 'autofocus' : '' ?>>
                    </label>
                    <label>Date
                        <input type="date" name="tx_date" value="<?= e($f['tx_date']) ?>" required>
                    </label>
                </div>
                <label>Category
                    <?php $selected = $f['category_id']; include ROOT . '/views/_category_select.php'; ?>
                </label>
                <label><span>Note <span class="muted">(optional)</span></span>
                    <input type="text" name="note" value="<?= e($f['note']) ?>" maxlength="200">
                </label>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add entry' ?></button>
                    <?php if ($editing): ?><a class="btn" href="<?= e(url('/money?month=' . $month)) ?>">Cancel</a><?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Last 6 months</h2>
            <div class="trend" role="img" aria-label="Income and expenses for the last six months">
                <?php foreach ($trend as $m => $t): ?>
                    <a class="trend-col <?= $m === $month ? 'active' : '' ?>" href="<?= e(url('/money?month=' . $m)) ?>"
                       title="<?= e(month_label($m)) ?>: income <?= e(money($t['income'])) ?>, expenses <?= e(money($t['expense'])) ?>">
                        <span class="trend-bars">
                            <span class="tb inc" style="height: <?= round($t['income'] / $trendMax * 100, 1) ?>%"></span>
                            <span class="tb exp" style="height: <?= round($t['expense'] / $trendMax * 100, 1) ?>%"></span>
                        </span>
                        <span class="trend-label"><?= e((new DateTime($m . '-01'))->format('M')) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <p class="legend small"><span class="dot inc"></span>Income <span class="dot exp"></span>Expenses</p>
        </section>
    </div>

    <section class="card">
        <div class="card-head">
            <h2>Entries</h2>
            <nav class="tabs tabs-small" aria-label="Filter">
                <?php foreach (['all' => 'All', 'expense' => 'Expenses', 'income' => 'Income'] as $k => $label): ?>
                    <a href="<?= e(url('/money?month=' . $month . '&type=' . $k)) ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php if ($byDate): ?>
            <?php foreach ($byDate as $date => $items): ?>
                <h3 class="date-head"><?= e(nice_date($date)) ?></h3>
                <ul class="tx-list">
                    <?php foreach ($items as $t): ?>
                        <li>
                            <span class="dot" style="background: <?= e($t['color'] ?? '#9ca3af') ?>"></span>
                            <span class="tx-main">
                                <span><?= e($t['category'] ?? 'Uncategorised') ?></span>
                                <?php if ($t['note']): ?><span class="muted small"><?= e($t['note']) ?></span><?php endif; ?>
                            </span>
                            <span class="amount <?= $t['type'] === 'income' ? 'pos' : 'neg' ?>"><?= $t['type'] === 'income' ? '+' : '−' ?><?= e(money((int) $t['amount_cents'], false)) ?></span>
                            <span class="row-actions">
                                <a class="icon-btn" href="<?= e(url('/money?month=' . $month . '&edit=' . (int) $t['id'])) ?>#tx-form">Edit</a>
                                <form method="post" action="<?= e(url('/money?month=' . $month)) ?>" data-confirm="Delete this entry?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                    <button type="submit" class="icon-btn danger">Delete</button>
                                </form>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty">No entries for <?= e(month_label($month)) ?>.</p>
        <?php endif; ?>
    </section>
</div>
