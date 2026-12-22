<header class="head">
    <div class="head-start">
        <a class="round" href="<?= e(url('/money')) ?>" aria-label="Back to Money"><?= icon('back') ?></a>
        <h1>Search</h1>
    </div>
</header>
<form method="get" action="<?= e(url('/search')) ?>" class="with-btn search" role="search">
    <input type="text" name="q" value="<?= e($query) ?>" maxlength="80" placeholder="Note, category, amount or task" aria-label="Search" enterkeyhint="search" autocomplete="off" required <?= $query === '' ? 'autofocus' : '' ?>>
    <button type="submit" class="btn btn-primary" aria-label="Search"><?= icon('search') ?></button>
</form>

<?php if ($query !== '' && !$rows && !$tasks): ?><p class="empty">Nothing found for “<?= e($query) ?>”.</p><?php endif; ?>

<?php if ($rows): $showDate = true; ?>
    <section class="sec">
        <div class="sec-head"><h2>Money</h2><span class="s"><?= (int) $sum['n'] ?> found</span></div>
        <div class="pair">
            <div class="fig"><span>Total in</span><strong class="pos"><?= e(money((int) $sum['income'], false)) ?></strong></div>
            <div class="fig"><span>Total out</span><strong><?= e(money((int) $sum['expense'], false)) ?></strong></div>
        </div>
        <ul class="list"><?php foreach ($rows as $t) { $href = '/money?month=' . substr($t['tx_date'], 0, 7) . '&edit=' . (int) $t['id']; include ROOT . '/views/_tx.php'; } ?></ul>
        <?php if ($sum['n'] > count($rows)): ?><p class="hint">Showing the newest <?= count($rows) ?>. The totals include all of them.</p><?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($tasks): ?>
    <section class="sec">
        <div class="sec-head"><h2>Tasks</h2></div>
        <ul class="list">
            <?php foreach ($tasks as $t): ?>
                <li><a class="row" href="<?= e(url('/tasks?view=' . ($t['is_done'] ? 'done' : 'all') . '&edit=' . (int) $t['id'])) ?>"><span class="row-main"><span class="t"><?= e($t['title']) ?></span><span class="s"><?= $t['is_done'] ? 'Done' : e($t['due_date'] ? nice_date($t['due_date']) : 'No date') ?></span></span></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
