<?php
$views = ['today' => 'Today', 'upcoming' => 'Upcoming', 'all' => 'All open', 'done' => 'Done'];
$view = $_GET['view'] ?? 'today';
if (!isset($views[$view])) {
    $view = 'today';
}
$recurrences = ['' => 'Does not repeat', 'daily' => 'Every day', 'weekly' => 'Every week', 'monthly' => 'Every month'];

/** Validate task form fields. Returns [data, error]. */
function task_input(array $src, array $recurrences): array
{
    $title = trim((string) ($src['title'] ?? ''));
    if ($title === '') {
        return [null, 'Give the task a title.'];
    }
    $due = trim((string) ($src['due_date'] ?? ''));
    if ($due !== '' && !valid_date($due)) {
        return [null, 'That due date is not valid.'];
    }
    $rec = (string) ($src['recurrence'] ?? '');
    if (!array_key_exists($rec, $recurrences)) {
        $rec = '';
    }
    $priority = (int) ($src['priority'] ?? 2);
    if ($priority < 1 || $priority > 3) {
        $priority = 2;
    }
    return [[
        'title'      => mb_substr($title, 0, 200),
        'notes'      => mb_substr(trim((string) ($src['notes'] ?? '')), 0, 2000) ?: null,
        'due_date'   => $due ?: null,
        'priority'   => $priority,
        'recurrence' => $rec ?: null,
    ], null];
}

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        [$data, $err] = task_input($_POST, $recurrences);
        if ($err) {
            flash($err, 'error');
        } elseif ($action === 'add') {
            q('INSERT INTO tasks (user_id, title, notes, due_date, priority, recurrence) VALUES (?, ?, ?, ?, ?, ?)', [
                uid(), $data['title'], $data['notes'], $data['due_date'], $data['priority'], $data['recurrence'],
            ]);
            flash('Task added.');
        } else {
            q('UPDATE tasks SET title = ?, notes = ?, due_date = ?, priority = ?, recurrence = ? WHERE id = ? AND user_id = ?', [
                $data['title'], $data['notes'], $data['due_date'], $data['priority'], $data['recurrence'], $id, uid(),
            ]);
            flash('Task updated.');
        }
    } elseif ($action === 'toggle') {
        toggle_task($id);
    } elseif ($action === 'delete') {
        q('DELETE FROM tasks WHERE id = ? AND user_id = ?', [$id, uid()]);
        flash('Task deleted.');
    } elseif ($action === 'clear_done') {
        q('DELETE FROM tasks WHERE user_id = ? AND is_done = 1', [uid()]);
        flash('Cleared completed tasks.');
    }
    redirect(safe_return($_POST['return'] ?? null, '/tasks?view=' . $view));
}

$today = today();
switch ($view) {
    case 'upcoming':
        $sql = 'SELECT * FROM tasks WHERE user_id = ? AND is_done = 0 AND due_date > ? ORDER BY due_date, priority, id';
        $params = [uid(), $today];
        break;
    case 'all':
        $sql = 'SELECT * FROM tasks WHERE user_id = ? AND is_done = 0 ORDER BY due_date IS NULL, due_date, priority, id';
        $params = [uid()];
        break;
    case 'done':
        $sql = 'SELECT * FROM tasks WHERE user_id = ? AND is_done = 1 ORDER BY completed_at DESC LIMIT 100';
        $params = [uid()];
        break;
    default:
        $sql = 'SELECT * FROM tasks WHERE user_id = ? AND is_done = 0 AND (due_date IS NULL OR due_date <= ?)
                ORDER BY due_date IS NULL, due_date, priority, id';
        $params = [uid(), $today];
}
$tasks = q($sql, $params)->fetchAll();

$counts = q(
    "SELECT
        SUM(is_done = 0 AND (due_date IS NULL OR due_date <= :t)) AS today,
        SUM(is_done = 0 AND due_date > :t) AS upcoming,
        SUM(is_done = 0) AS all_open,
        SUM(is_done = 1) AS done
     FROM tasks WHERE user_id = :u",
    ['t' => $today, 'u' => uid()]
)->fetch();
$counts = ['today' => (int) $counts['today'], 'upcoming' => (int) $counts['upcoming'], 'all' => (int) $counts['all_open'], 'done' => (int) $counts['done']];

$editing = null;
if (isset($_GET['edit'])) {
    $editing = q('SELECT * FROM tasks WHERE id = ? AND user_id = ?', [(int) $_GET['edit'], uid()])->fetch() ?: null;
}

render('tasks', compact('views', 'view', 'tasks', 'counts', 'editing', 'recurrences'), 'Tasks');
