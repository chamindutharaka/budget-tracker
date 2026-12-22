<?php
$return = '/tasks?view=' . $view;
$showActions = true;
$f = $editing ?? ['id' => 0, 'title' => '', 'notes' => '', 'due_date' => $view === 'today' ? today() : '', 'priority' => 2, 'recurrence' => ''];
?>
<div class="page-head">
    <h1>Tasks</h1>
</div>

<div class="grid-2 tasks-layout">
    <section class="card" id="task-form">
        <h2><?= $editing ? 'Edit task' : 'New task' ?></h2>
        <form method="post" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
            <input type="hidden" name="return" value="<?= e($return) ?>">
            <label>Title
                <input type="text" name="title" value="<?= e($f['title']) ?>" maxlength="200" required <?= $editing ? 'autofocus' : '' ?>>
            </label>
            <div class="form-row">
                <label>Due date
                    <input type="date" name="due_date" value="<?= e($f['due_date']) ?>">
                </label>
                <label>Priority
                    <select name="priority">
                        <?php foreach ([1 => 'High', 2 => 'Normal', 3 => 'Low'] as $p => $label): ?>
                            <option value="<?= $p ?>" <?= (int) $f['priority'] === $p ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <label>Repeat
                <select name="recurrence">
                    <?php foreach ($recurrences as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= (string) $f['recurrence'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><span>Notes <span class="muted">(optional)</span></span>
                <textarea name="notes" rows="2" maxlength="2000"><?= e($f['notes']) ?></textarea>
            </label>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add task' ?></button>
                <?php if ($editing): ?><a class="btn" href="<?= e(url($return)) ?>">Cancel</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="card">
        <nav class="tabs" aria-label="Task views">
            <?php foreach ($views as $key => $label): ?>
                <a href="<?= e(url('/tasks?view=' . $key)) ?>" class="<?= $key === $view ? 'active' : '' ?>">
                    <?= e($label) ?> <span class="count"><?= (int) $counts[$key] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($tasks): ?>
            <ul class="task-list">
                <?php foreach ($tasks as $task) { include ROOT . '/views/_task.php'; } ?>
            </ul>
            <?php if ($view === 'done'): ?>
                <form method="post" data-confirm="Delete all completed tasks? This cannot be undone." class="right">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear_done">
                    <input type="hidden" name="return" value="<?= e($return) ?>">
                    <button type="submit" class="btn btn-small danger">Clear completed</button>
                </form>
            <?php endif; ?>
        <?php else: ?>
            <p class="empty">
                <?= ['today' => 'Nothing due today. Enjoy it!', 'upcoming' => 'No upcoming tasks.', 'all' => 'No open tasks.', 'done' => 'No completed tasks yet.'][$view] ?>
            </p>
        <?php endif; ?>
    </section>
</div>
