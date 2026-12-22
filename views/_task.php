<?php
/** One task row. Needs $task and $return (page to come back to). */
$overdue = !$task['is_done'] && $task['due_date'] && $task['due_date'] < today();
$prio = [1 => 'High', 2 => '', 3 => 'Low'][(int) $task['priority']] ?? '';
?>
<li class="task <?= $task['is_done'] ? 'is-done' : '' ?> prio-<?= (int) $task['priority'] ?>">
    <form method="post" action="<?= e(url('/tasks')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
        <input type="hidden" name="return" value="<?= e($return) ?>">
        <button type="submit" class="check" aria-label="<?= $task['is_done'] ? 'Mark as not done' : 'Mark as done' ?>: <?= e($task['title']) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        </button>
    </form>
    <div class="task-body">
        <div class="task-title"><?= e($task['title']) ?></div>
        <div class="task-meta">
            <?php if ($task['due_date']): ?>
                <span class="<?= $overdue ? 'overdue' : '' ?>"><?= $overdue ? 'Overdue · ' : '' ?><?= e(nice_date($task['due_date'])) ?></span>
            <?php endif; ?>
            <?php if ($prio): ?><span class="pill pill-p<?= (int) $task['priority'] ?>"><?= e($prio) ?></span><?php endif; ?>
            <?php if ($task['recurrence']): ?><span class="pill">↻ <?= e(ucfirst($task['recurrence'])) ?></span><?php endif; ?>
            <?php if ($task['notes']): ?><span class="notes"><?= e(mb_strimwidth($task['notes'], 0, 80, '…')) ?></span><?php endif; ?>
        </div>
    </div>
    <?php if (!empty($showActions)): ?>
        <div class="row-actions">
            <a class="icon-btn" href="<?= e(url('/tasks?view=' . $view . '&edit=' . (int) $task['id'])) ?>#task-form" aria-label="Edit task">Edit</a>
            <form method="post" action="<?= e(url('/tasks')) ?>" data-confirm="Delete this task?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
                <input type="hidden" name="return" value="<?= e($return) ?>">
                <button type="submit" class="icon-btn danger" aria-label="Delete task">Delete</button>
            </form>
        </div>
    <?php endif; ?>
</li>
