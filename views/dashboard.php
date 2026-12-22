<?php
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$net = (int) $totals['income'] - (int) $totals['expense'];
$maxSpent = 1;
foreach ($byCategory as $r) {
    $maxSpent = max($maxSpent, (int) $r['spent'], (int) $r['limit_cents']);
}
$return = '/';
?>
<div class="page-head">
    <div>
        <h1><?= e($greeting) ?>, <?= e(current_user()['username']) ?></h1>
        <p class="muted"><?= e(date('l, F j')) ?></p>
    </div>
</div>

<section class="stats">
    <div class="stat">
        <span class="stat-label">Income · <?= e(date('M')) ?></span>
        <span class="stat-value pos"><?= e(money((int) $totals['income'])) ?></span>
    </div>
    <div class="stat">
        <span class="stat-label">Spent · <?= e(date('M')) ?></span>
        <span class="stat-value neg"><?= e(money((int) $totals['expense'])) ?></span>
        <?php if ($totalBudget > 0): ?>
            <span class="stat-sub"><?= e(money($totalBudget - (int) $totals['expense'])) ?> left of budget</span>
        <?php endif; ?>
    </div>
    <div class="stat">
        <span class="stat-label">Balance · <?= e(date('M')) ?></span>
        <span class="stat-value <?= $net >= 0 ? 'pos' : 'neg' ?>"><?= e(money($net)) ?></span>
    </div>
    <div class="stat">
        <span class="stat-label">Spent today</span>
        <span class="stat-value"><?= e(money($spentToday)) ?></span>
    </div>
</section>

<?php if ($accounts): ?>
    <section class="card">
        <div class="card-head">
            <h2>Loans, cards &amp; investments</h2>
            <a href="<?= e(url('/accounts')) ?>" class="link">Accounts →</a>
        </div>
        <div class="mini-stats">
            <span><span class="muted small">You owe</span><strong class="neg"><?= e(money($accTotals['owe'])) ?></strong></span>
            <span><span class="muted small">Owed to you</span><strong class="pos"><?= e(money($accTotals['owed'])) ?></strong></span>
            <span><span class="muted small">In business</span><strong><?= e(money($accTotals['invested'])) ?></strong></span>
            <span><span class="muted small">Net position</span><strong class="<?= $accTotals['net'] >= 0 ? 'pos' : 'neg' ?>"><?= e(money($accTotals['net'])) ?></strong></span>
        </div>
        <?php if ($dues): ?>
            <h3 class="sub-head">Due this week</h3>
            <?php include ROOT . '/views/_dues.php'; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>

<div class="grid-2">
    <section class="card">
        <div class="card-head">
            <h2>Today's tasks</h2>
            <a href="<?= e(url('/tasks')) ?>" class="link">All tasks →</a>
        </div>
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="quick_task">
            <input type="text" name="title" placeholder="Add a task for today…" maxlength="200" required aria-label="New task">
            <button type="submit" class="btn">Add</button>
        </form>
        <?php if ($tasks): ?>
            <ul class="task-list">
                <?php foreach ($tasks as $task) { include ROOT . '/views/_task.php'; } ?>
            </ul>
        <?php else: ?>
            <p class="empty">Nothing left for today<?= $doneToday ? ' — ' . $doneToday . ' done 🎉' : '.' ?></p>
        <?php endif; ?>
        <?php if ($tasks && $doneToday): ?>
            <p class="muted small"><?= (int) $doneToday ?> completed today.</p>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Quick add money</h2>
            <a href="<?= e(url('/money')) ?>" class="link">All entries →</a>
        </div>
        <form method="post" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="quick_expense">
            <div class="form-row">
                <label>Amount
                    <input type="text" name="amount" inputmode="decimal" placeholder="0.00" required autocomplete="off">
                </label>
                <label>Category
                    <?php include ROOT . '/views/_category_select.php'; ?>
                </label>
            </div>
            <label><span>Note <span class="muted">(optional)</span></span>
                <input type="text" name="note" maxlength="200" placeholder="e.g. Lunch, bus fare">
            </label>
            <button type="submit" class="btn btn-primary">Save for today</button>
        </form>

        <?php if ($recent): ?>
            <h3 class="sub-head">Recent</h3>
            <ul class="tx-list compact">
                <?php foreach ($recent as $t): ?>
                    <li>
                        <span class="dot" style="background: <?= e($t['color'] ?? '#9ca3af') ?>"></span>
                        <span class="tx-main">
                            <span><?= e($t['note'] ?: ($t['category'] ?? 'Uncategorised')) ?></span>
                            <span class="muted small"><?= e(nice_date($t['tx_date'])) ?><?= $t['note'] && $t['category'] ? ' · ' . e($t['category']) : '' ?></span>
                        </span>
                        <span class="amount <?= $t['type'] === 'income' ? 'pos' : 'neg' ?>"><?= $t['type'] === 'income' ? '+' : '−' ?><?= e(money((int) $t['amount_cents'], false)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card-head">
        <h2>Spending this month</h2>
        <a href="<?= e(url('/budgets')) ?>" class="link">Set budgets →</a>
    </div>
    <?php if ($byCategory): ?>
        <ul class="bars">
            <?php foreach ($byCategory as $r):
                $spent = (int) $r['spent'];
                $limit = (int) $r['limit_cents'];
                $pct = $limit ? $spent / $limit * 100 : 0;
                $state = !$limit ? '' : ($pct >= 100 ? 'over' : ($pct >= 80 ? 'warn' : 'ok'));
                $width = $limit ? min(100, $pct) : $spent / $maxSpent * 100;
            ?>
                <li class="bar-row <?= $state ?>">
                    <div class="bar-label">
                        <span><span class="dot" style="background: <?= e($r['color']) ?>"></span><?= e($r['name']) ?></span>
                        <span class="muted small">
                            <?= e(money($spent)) ?><?= $limit ? ' of ' . e(money($limit)) . ' · ' . round($pct) . '%' : '' ?>
                        </span>
                    </div>
                    <div class="bar"><span style="width: <?= round($width, 1) ?>%; <?= $limit ? '' : 'background:' . e($r['color']) ?>"></span></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">No spending recorded this month yet.</p>
    <?php endif; ?>
</section>
