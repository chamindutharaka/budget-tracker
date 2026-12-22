<?php
$left = $totalLimit - $totalSpent;
$totalPct = $totalLimit ? min(100, $totalSpent / $totalLimit * 100) : 0;
?>
<div class="page-head">
    <h1>Budgets</h1>
    <nav class="month-nav" aria-label="Month">
        <a class="btn btn-small" href="<?= e(url('/budgets?month=' . shift_month($month, -1))) ?>" aria-label="Previous month">‹</a>
        <strong><?= e(month_label($month)) ?></strong>
        <a class="btn btn-small" href="<?= e(url('/budgets?month=' . shift_month($month, 1))) ?>" aria-label="Next month">›</a>
    </nav>
</div>

<section class="stats stats-3">
    <div class="stat"><span class="stat-label">Budgeted</span><span class="stat-value"><?= e(money($totalLimit)) ?></span></div>
    <div class="stat"><span class="stat-label">Spent</span><span class="stat-value neg"><?= e(money($totalSpent)) ?></span></div>
    <div class="stat"><span class="stat-label"><?= $left >= 0 ? 'Left' : 'Over budget' ?></span><span class="stat-value <?= $left >= 0 ? 'pos' : 'neg' ?>"><?= e(money(abs($left))) ?></span></div>
</section>

<div class="grid-2 budgets-layout">
    <section class="card">
        <div class="card-head">
            <h2>Monthly limits</h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="copy_previous">
                <input type="hidden" name="month" value="<?= e($month) ?>">
                <button type="submit" class="btn btn-small">Copy last month</button>
            </form>
        </div>
        <p class="muted small">Leave a box empty for no limit. Bars turn amber at 80% and red when you go over.</p>
        <form method="post" class="budget-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_limits">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <ul class="bars">
                <?php foreach ($rows as $r):
                    $spent = (int) $r['spent'];
                    $limit = (int) $r['limit_cents'];
                    $pct = $limit ? $spent / $limit * 100 : 0;
                    $state = !$limit ? 'none' : ($pct >= 100 ? 'over' : ($pct >= 80 ? 'warn' : 'ok'));
                ?>
                    <li class="bar-row <?= $state ?>">
                        <div class="bar-label">
                            <label for="limit-<?= (int) $r['id'] ?>"><span class="dot" style="background: <?= e($r['color']) ?>"></span><?= e($r['name']) ?></label>
                            <input id="limit-<?= (int) $r['id'] ?>" class="limit-input" type="text" inputmode="decimal" name="limit[<?= (int) $r['id'] ?>]"
                                   value="<?= $limit ? e(money_input($limit)) : '' ?>" placeholder="No limit" autocomplete="off">
                        </div>
                        <div class="bar"><span style="width: <?= $limit ? round(min(100, $pct), 1) : 0 ?>%"></span></div>
                        <div class="muted small">
                            Spent <?= e(money($spent)) ?>
                            <?php if ($limit): ?>
                                · <?= $spent <= $limit ? e(money($limit - $spent)) . ' left' : '<strong class="neg">' . e(money($spent - $limit)) . ' over</strong>' ?>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($uncategorised): ?>
                <p class="muted small">Plus <?= e(money($uncategorised)) ?> uncategorised spending.</p>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">Save budget</button>
        </form>
    </section>

    <section class="card">
        <h2>Categories</h2>
        <ul class="cat-list">
            <?php foreach ($allCategories as $c): ?>
                <li>
                    <form method="post" class="cat-edit">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename_category">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="month" value="<?= e($month) ?>">
                        <input type="color" name="color" value="<?= e($c['color']) ?>" aria-label="Colour">
                        <input type="text" name="name" value="<?= e($c['name']) ?>" maxlength="50" aria-label="Category name" required>
                        <span class="pill <?= $c['type'] === 'income' ? 'pill-inc' : '' ?>"><?= e(ucfirst($c['type'])) ?></span>
                        <button type="submit" class="icon-btn">Save</button>
                    </form>
                    <form method="post" data-confirm="Delete “<?= e($c['name']) ?>”? Past entries stay, marked Uncategorised.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="month" value="<?= e($month) ?>">
                        <button type="submit" class="icon-btn danger" aria-label="Delete category">Delete</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <h3 class="sub-head">Add category</h3>
        <form method="post" class="cat-add">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <input type="hidden" name="month" value="<?= e($month) ?>">
            <input type="color" name="color" value="#0f766e" aria-label="Colour">
            <input type="text" name="name" placeholder="Name" maxlength="50" required aria-label="New category name">
            <select name="type" aria-label="Type">
                <option value="expense">Expense</option>
                <option value="income">Income</option>
            </select>
            <button type="submit" class="btn">Add</button>
        </form>
    </section>
</div>
