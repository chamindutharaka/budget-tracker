<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

start_session();

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = config('base_path') ?: '';
if ($base !== '' && strpos($path, $base) === 0) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim($path, '/');

$routes = [
    '/'         => ['dashboard', true],
    '/tasks'    => ['tasks',     true],
    '/money'    => ['money',     true],
    '/budgets'  => ['budgets',   true],
    '/accounts' => ['accounts',  true],
    '/camping'  => ['camping',   true],
    '/camp'     => ['camp',      true],
    '/bills'    => ['bills',     true],
    '/goals'    => ['goals',     true],
    '/goal'     => ['goal',      true],
    '/search'   => ['search',    true],
    '/more'     => ['more',      true],
    '/rides'    => ['rides',     true],
    '/account'  => ['account',   true],
    '/settings' => ['settings',  true],
    '/export'   => ['export',    true],
    '/logout'   => ['logout',    true],
    '/login'    => ['login',     false],
    '/setup'    => ['setup',     false],
];

if (!isset($routes[$path])) {
    not_found();
}

[$page, $needsLogin] = $routes[$path];

if ($needsLogin) {
    if (user_count() === 0) {
        redirect('/setup');
    }
    require_login();
}

require ROOT . '/pages/' . $page . '.php';
