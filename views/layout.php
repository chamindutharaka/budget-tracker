<?php
$current = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(config('base_path') ?: '')), '/');
$nav = [
    '/'         => ['Home',     'M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
    '/tasks'    => ['Tasks',    'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9'],
    '/money'    => ['Money',    'M3 7h18v12H3zM3 11h18M7 15h3'],
    '/budgets'  => ['Budgets',  'M12 3v9l7 4M21 12a9 9 0 1 1-9-9'],
    '/accounts' => ['Accounts', 'M3 10h18M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18M12 3l9 5H3z'],
    '/settings' => ['Settings', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z'],
];
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle ? $pageTitle . ' · ' . config('app_name') : config('app_name')) ?></title>
    <meta name="theme-color" content="#0f766e">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= e(url('/assets/icon.svg')) ?>" type="image/svg+xml">
    <link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>?v=2">
    <script src="<?= e(url('/assets/app.js')) ?>?v=2" defer></script>
</head>
<body class="<?= $withNav ? 'has-nav' : 'auth' ?>">
<?php if ($withNav): ?>
    <header class="topbar">
        <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(url('/assets/icon.svg')) ?>" alt="" width="26" height="26"><?= e(config('app_name')) ?></a>
        <nav class="nav" aria-label="Main">
            <?php foreach ($nav as $href => [$label, $path]): ?>
                <?php $isActive = $current === $href || ($href === '/accounts' && $current === '/account'); ?>
                <a href="<?= e(url($href)) ?>" class="<?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $path ?>"/></svg><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="<?= e(url('/logout')) ?>" class="logout">
            <?= csrf_field() ?>
            <button type="submit" class="btn-link">Log out</button>
        </form>
    </header>
<?php endif; ?>
<main class="container">
    <?php if ($flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    <?= $content ?>
</main>
</body>
</html>
