<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$GLOBALS['CONFIG'] = require ROOT . '/config.php';
// Git deploys can delete files that aren't in the repository, so a "planner-data" folder
// above the web folder is used for the database, sessions and backups when it exists.
$privateDir = find_private_dir(ROOT);
if ($privateDir !== null) {
    $GLOBALS['CONFIG']['db_path'] = $privateDir . '/app.db';
}
// Optional per-server overrides that git never touches (see README).
foreach ([ROOT, $privateDir] as $dir) {
    if ($dir !== null && is_file($dir . '/config.local.php')) {
        $GLOBALS['CONFIG'] = array_merge($GLOBALS['CONFIG'], require $dir . '/config.local.php');
    }
}
unset($privateDir, $dir);

date_default_timezone_set(config('timezone') ?: 'UTC');
ini_set('display_errors', '0');
error_reporting(E_ALL);

/** Nearest "planner-data" folder above the app, ignoring any inside public_html (web-visible). */
function find_private_dir(string $from): ?string
{
    $dir = dirname($from);
    for ($i = 0; $i < 5 && $dir !== dirname($dir); $i++, $dir = dirname($dir)) {
        // @: hosts may forbid looking this far up (open_basedir).
        if (!in_array('public_html', explode('/', $dir), true) && @is_dir($dir . '/planner-data')) {
            return $dir . '/planner-data';
        }
    }
    return null;
}

function config(string $key)
{
    return $GLOBALS['CONFIG'][$key] ?? null;
}

require __DIR__ . '/accounts.php';
require __DIR__ . '/camping.php';
require __DIR__ . '/bills.php';
require __DIR__ . '/ui.php';

/* ---------------------------------------------------------------- database */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $path = config('db_path');
    $dir  = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    // Each step runs once, in order. Existing databases are upgraded automatically.
    // To change the database: add a new numbered file here; never edit an old one.
    $steps = [
        1 => 'schema.sql',
        2 => 'migrations/002_accounts.sql',
        3 => 'migrations/003_friends_rides.sql',
        4 => 'migrations/004_camping.sql',
        5 => 'migrations/005_bills_goals.sql',
    ];
    $latest = max(array_keys($steps));
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version >= $latest) {
        return;
    }
    if ($version > 0) {
        snapshot_db($pdo, 'before-v' . $latest);
    }

    // Off while tables are rebuilt; otherwise dropping one would delete the rows linked to it.
    $pdo->exec('PRAGMA foreign_keys = OFF');
    try {
        $pdo->exec('BEGIN IMMEDIATE');
        // Re-read under the lock: another request may have just upgraded.
        $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        foreach ($steps as $v => $file) {
            if ($version < $v) {
                $pdo->exec(file_get_contents(__DIR__ . '/' . $file));
                $pdo->exec('PRAGMA user_version = ' . $v);
            }
        }
        if ($pdo->query('PRAGMA foreign_key_check')->fetch()) {
            throw new RuntimeException('Database upgrade failed its link check.');
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        try {
            $pdo->exec('ROLLBACK');
        } catch (Throwable $ignored) {
        }
        throw $e;
    }
    $pdo->exec('PRAGMA foreign_keys = ON');
}

/** Folder that holds the database; backups go next to it. */
function data_dir(): string
{
    return dirname(config('db_path'));
}

/** Save a consistent copy of the database in backups/ and return its path. */
function snapshot_db(PDO $pdo, string $prefix): string
{
    $dir = data_dir() . '/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $file = $dir . '/' . $prefix . '-' . date('Y-m-d_His') . '-' . bin2hex(random_bytes(3)) . '.db';
    try {
        $pdo->exec('VACUUM INTO ' . $pdo->quote($file));
    } catch (PDOException $e) {
        // SQLite older than 3.27 has no VACUUM INTO.
        if (!copy(config('db_path'), $file)) {
            throw new RuntimeException('Could not back up the database.');
        }
    }
    return $file;
}

/** Run a prepared statement and return it. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/* ----------------------------------------------------------------- session */

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function start_session(): void
{
    $lifetime = 60 * 60 * 24 * (int) (config('session_days') ?: 30);
    $dir = data_dir() . '/sessions';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    // Own session folder: shared hosts often wipe the shared /tmp too early.
    session_save_path($dir);
    ini_set('session.gc_maxlifetime', (string) $lifetime);
    ini_set('session.use_strict_mode', '1');
    session_name('planner_sid');
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => (config('base_path') ?: '') . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ------------------------------------------------------------------ output */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return (config('base_path') ?: '') . $path;
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/** Only allow redirects back to our own pages. */
function safe_return(?string $path, string $fallback): string
{
    if ($path && preg_match('#^/(?!/)[A-Za-z0-9/_\-?=&%.]*$#', $path)) {
        return $path;
    }
    return $fallback;
}

function flash(?string $message = null, string $type = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function render(string $__file, array $__vars = [], string $pageTitle = '', bool $withNav = true): void
{
    // Underscored so page variables such as $view can't be shadowed.
    extract($__vars, EXTR_SKIP);
    ob_start();
    require ROOT . '/views/' . $__file . '.php';
    $content = ob_get_clean();
    $flash = flash();
    require ROOT . '/views/layout.php';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function not_found(): void
{
    http_response_code(404);
    render('404', [], 'Not found', (bool) current_user());
    exit;
}

/* -------------------------------------------------------------------- CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

/* -------------------------------------------------------------------- auth */

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $uid = $_SESSION['uid'] ?? null;
    $user = $uid ? (q('SELECT id, username, currency FROM users WHERE id = ?', [$uid])->fetch() ?: null) : null;
    return $user;
}

function uid(): int
{
    return (int) current_user()['id'];
}

function require_login(): void
{
    if (!current_user()) {
        redirect('/login');
    }
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    unset($_SESSION['csrf']);
}

function user_count(): int
{
    return (int) q('SELECT COUNT(*) FROM users')->fetchColumn();
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

function too_many_attempts(string $ip): bool
{
    q('DELETE FROM login_attempts WHERE attempted_at < ?', [time() - 3600]);
    $n = (int) q('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?', [$ip, time() - 900])->fetchColumn();
    return $n >= 5;
}

function record_attempt(string $ip): void
{
    q('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)', [$ip, time()]);
}

function clear_attempts(string $ip): void
{
    q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
}

function seed_categories(int $userId): void
{
    $defaults = [
        ['Food & Groceries', 'expense', '#f59e0b'],
        ['Transport',        'expense', '#3b82f6'],
        ['Bills & Utilities','expense', '#ef4444'],
        ['Rent / Housing',   'expense', '#8b5cf6'],
        ['Shopping',         'expense', '#ec4899'],
        ['Health',           'expense', '#10b981'],
        ['Entertainment',    'expense', '#06b6d4'],
        ['Other',            'expense', '#6b7280'],
        ['Salary',           'income',  '#16a34a'],
        ['Business',         'income',  '#0ea5e9'],
        ['Other income',     'income',  '#84cc16'],
    ];
    foreach ($defaults as [$name, $type, $color]) {
        q('INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)', [$userId, $name, $type, $color]);
    }
}

/* ------------------------------------------------------------ money/dates */

/** "1,250.5" -> 125050. Returns null when invalid or not positive. */
function parse_money($input): ?int
{
    $s = str_replace([',', ' '], '', trim((string) $input));
    if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $s)) {
        return null;
    }
    [$whole, $frac] = array_pad(explode('.', $s, 2), 2, '');
    $cents = (int) $whole * 100 + (int) str_pad($frac, 2, '0');
    return $cents > 0 ? $cents : null;
}

function money(int $cents, bool $withCurrency = true): string
{
    $s = number_format(abs($cents) / 100, $cents % 100 ? 2 : 0);
    $sign = $cents < 0 ? '-' : '';
    $cur = current_user()['currency'] ?? config('currency');
    return $withCurrency ? $sign . $cur . ' ' . $s : $sign . $s;
}

function money_input(int $cents): string
{
    return number_format($cents / 100, $cents % 100 ? 2 : 0, '.', '');
}

function today(): string
{
    return date('Y-m-d');
}

function valid_date($s): ?string
{
    $s = (string) $s;
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : null;
}

function valid_month($s): ?string
{
    $s = (string) $s;
    $d = DateTime::createFromFormat('!Y-m', $s);
    return ($d && $d->format('Y-m') === $s) ? $s : null;
}

function shift_month(string $month, int $by): string
{
    return (new DateTime($month . '-01'))->modify(($by >= 0 ? '+' : '') . $by . ' month')->format('Y-m');
}

function month_label(string $month): string
{
    return (new DateTime($month . '-01'))->format('F Y');
}

function nice_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $t = today();
    if ($date === $t) return 'Today';
    if ($date === date('Y-m-d', strtotime('+1 day'))) return 'Tomorrow';
    if ($date === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday';
    $d = new DateTime($date);
    return $d->format($d->format('Y') === date('Y') ? 'D, M j' : 'M j, Y');
}

function next_due(string $from, string $recurrence): string
{
    $map = ['daily' => '+1 day', 'weekly' => '+1 week', 'monthly' => '+1 month'];
    return (new DateTime($from))->modify($map[$recurrence])->format('Y-m-d');
}

/** Category rows for the current user, optionally of one type. */
function categories(?string $type = null): array
{
    if ($type) {
        return q('SELECT * FROM categories WHERE user_id = ? AND type = ? ORDER BY name', [uid(), $type])->fetchAll();
    }
    return q('SELECT * FROM categories WHERE user_id = ? ORDER BY type DESC, name', [uid()])->fetchAll();
}

/** Shared handler for the task checkbox (used by Dashboard and Tasks pages). */
function toggle_task(int $id): void
{
    $task = q('SELECT * FROM tasks WHERE id = ? AND user_id = ?', [$id, uid()])->fetch();
    if (!$task) {
        return;
    }
    if ((int) $task['is_done'] === 1) {
        q('UPDATE tasks SET is_done = 0, completed_at = NULL WHERE id = ?', [$id]);
        return;
    }
    // Local time from PHP (SQLite's CURRENT_TIMESTAMP is UTC).
    q('UPDATE tasks SET is_done = 1, completed_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    if ($task['recurrence']) {
        $base = $task['due_date'] ?: today();
        $next = next_due($base, $task['recurrence']);
        // If it was overdue, skip ahead so the next one isn't already late.
        while ($next < today()) {
            $next = next_due($next, $task['recurrence']);
        }
        q(
            'INSERT INTO tasks (user_id, title, notes, due_date, priority, recurrence) VALUES (?, ?, ?, ?, ?, ?)',
            [uid(), $task['title'], $task['notes'], $next, $task['priority'], $task['recurrence']]
        );
    }
}
