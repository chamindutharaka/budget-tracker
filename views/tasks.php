<?php
$return = '/tasks?view=' . $view;
$f = $editing ?? ['id' => 0, 'title' => '', 'notes' => '', 'due_date' => $view === 'upcoming' ? date('Y-m-d', strtotime('+1 day')) : today(), 'priority' => 2, 'recurrence' => ''];
$short = ['today' => 'Today', 'upcoming' => 'Later', 'all' => 'All', 'done' => 'Done'];
?>
<header class="head">
    <h1>Tasks</h1>
    <button type="button" class="round accent" data-sheet="task-sheet" aria-label="Add task"><?= icon('plus') ?></button>
</header>

<nav class="seg" aria-label="Show">
    <?php foreach ($short as $key => $label): ?>
        <a href="<?= e(url('/tasks?view=' . $key)) ?>" class="<?= $key === $view ? 'active' : '' ?>" <?= $key === $view ? 'aria-current="page"' : '' ?>><?= e($label) ?><?= $counts[$key] && $key !== 'done' ? '&nbsp;' . (int) $counts[$key] : '' ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($tasks): ?>
    <ul class="list"><?php foreach ($tasks as $task) { include ROOT . '/views/_task.php'; } ?></ul>
    <?php if ($view === 'done'): ?>
        <form method="post" data-confirm="Delete all completed tasks? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear_done">
            <input type="hidden" name="return" value="<?= e($return) ?>">
            <button type="submit" class="btn btn-danger btn-block">Delete completed tasks</button>
        </form>
    <?php endif; ?>
<?php else: ?>
    <p class="empty"><?= ['today' => 'Nothing to do today.', 'upcoming' => 'Nothing planned for later.', 'all' => 'No open tasks.', 'done' => 'Finished tasks appear here.'][$view] ?></p>
<?php endif; ?>

<?php sheet_open('task-sheet', $editing ? 'Edit task' : 'New task', $editing || isset($_GET['add']), $editing || isset($_GET['add']) ? $return : ''); ?>
    <form method="post" action="<?= e(url($return)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
        <input type="hidden" name="return" value="<?= e($return) ?>">
        <label>What needs doing?
            <input type="text" name="title" value="<?= e($f['title']) ?>" maxlength="200" required <?= $editing ? '' : 'autofocus' ?>>
        </label>
        <div class="two">
            <label>When <input type="date" name="due_date" value="<?= e($f['due_date']) ?>"></label>
            <label>Repeat
                <select name="recurrence">
                    <?php foreach (['' => 'Never', 'daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month'] as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= (string) $f['recurrence'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <fieldset class="field">
            <legend class="sr-only">Priority</legend>
            <div class="seg">
                <?php foreach ([3 => 'Low', 2 => 'Normal', 1 => 'High'] as $p => $label): ?>
                    <label><input type="radio" name="priority" value="<?= $p ?>" <?= (int) $f['priority'] === $p ? 'checked' : '' ?>><span><?= $label ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label>Notes <textarea name="notes" rows="2" maxlength="2000"><?= e($f['notes']) ?></textarea></label>
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Save' : 'Add task' ?></button>
        <?php if ($editing): ?><button type="submit" form="task-delete" class="btn btn-danger">Delete task</button><?php endif; ?>
    </form>
    <?php if ($editing): ?>
        <form method="post" action="<?= e(url($return)) ?>" id="task-delete" data-confirm="Delete this task?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
            <input type="hidden" name="return" value="<?= e($return) ?>">
        </form>
    <?php endif; ?>
<?php sheet_close(); ?>
