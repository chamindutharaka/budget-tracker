<?php
/** One task row. Needs $task and $return (page to come back to). */
$late = !$task['is_done'] && $task['due_date'] && $task['due_date'] < today();
$bits = array_filter([
    (int) $task['priority'] === 1 && !$task['is_done'] ? 'High priority' : null,
    $task['recurrence'] ? 'Repeats ' . $task['recurrence'] : null,
    $task['notes'] ? mb_strimwidth($task['notes'], 0, 80, '…') : null,
]);
$dateText = $task['due_date'] && ($late || $task['due_date'] !== today()) ? ($late ? 'Late since ' . date('M j', strtotime($task['due_date'])) : nice_date($task['due_date'])) : null;
?>
<li class="task <?= $task['is_done'] ? 'done' : '' ?> <?= (int) $task['priority'] === 1 ? 'high' : '' ?>">
    <form method="post" action="<?= e(url('/tasks')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
        <input type="hidden" name="return" value="<?= e($return) ?>">
        <button type="submit" class="tick" aria-label="<?= $task['is_done'] ? 'Mark as not done' : 'Mark as done' ?>: <?= e($task['title']) ?>"><span><?= icon('check') ?></span></button>
    </form>
    <a class="row" href="<?= e(url('/tasks?view=' . ($view ?? 'today') . '&edit=' . (int) $task['id'])) ?>">
        <span class="row-main">
            <span class="t wrap"><?= e($task['title']) ?></span>
            <?php if ($dateText || $bits): ?><span class="s"><?php if ($dateText): ?><span class="<?= $late ? 'neg' : '' ?>"><?= e($dateText) ?></span><?= $bits ? ' · ' : '' ?><?php endif; ?><?= e(implode(' · ', $bits)) ?></span><?php endif; ?>
        </span>
    </a>
</li>
