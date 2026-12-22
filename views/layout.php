<?php
$current = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(config('base_path') ?: '')), '/');
$section = ['/account' => '/accounts', '/goal' => '/goals', '/search' => '/money', '/camp' => '/camping'][$current] ?? $current;
$links = [
    '/' => ['Home', 'home'], '/money' => ['Money', 'money'], '/tasks' => ['Tasks', 'tasks'], '/budgets' => ['Budgets', 'budgets'], '/bills' => ['Bills', 'bills'], '/goals' => ['Savings goals', 'goals'],
    '/accounts' => ['Loans & accounts', 'accounts'], '/rides' => ['Rides', 'rides'], '/camping' => ['Camping', 'camping'], '/settings' => ['Settings', 'settings'],
];
$inTabs = ['/', '/money', '/tasks'];
$tab = function (string $href, string $label, string $icon, bool $active): string {
    return '<a href="' . e(url($href)) . '"' . ($active ? ' class="active" aria-current="page"' : '') . '>' . icon($icon) . '<span>' . e($label) . '</span></a>';
};
?><!doctype html>
<html lang="en"<?= theme() === 'auto' ? '' : ' data-theme="' . theme() . '"' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle ? $pageTitle . ' · ' . config('app_name') : config('app_name')) ?></title>
    <?php if (theme() === 'auto'): ?>
        <meta name="theme-color" content="#f4f5f8" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0f1115" media="(prefers-color-scheme: dark)">
    <?php else: ?>
        <meta name="theme-color" content="<?= theme() === 'dark' ? '#0f1115' : '#f4f5f8' ?>">
    <?php endif; ?>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="<?= e(asset('icon.svg')) ?>" type="image/svg+xml">
    <link rel="apple-touch-icon" href="<?= e(asset('icon-180.png')) ?>">
    <link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
    <script src="<?= e(asset('app.js')) ?>" defer></script>
    <noscript><style>dialog.sheet{display:block;position:static;margin:1rem auto}</style></noscript>
</head>
<body class="<?= $withNav ? 'app' : 'auth' ?>">
<?php if ($withNav): ?>
    <nav class="side" aria-label="Main">
        <a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(asset('icon.svg')) ?>" alt="" width="28" height="28"><?= e(config('app_name')) ?></a>
        <button type="button" class="btn btn-primary" data-sheet="add-menu"><?= icon('plus') ?>Add</button>
        <?php foreach ($links as $href => [$label, $ic]) { echo $tab($href, $label, $ic, $section === $href); } ?>
    </nav>
<?php endif; ?>
<main class="page">
    <?php if ($flash): ?>
        <div class="toast toast-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    <?= $content ?>
</main>
<?php if ($withNav): ?>
    <nav class="tabbar" aria-label="Main">
        <?= $tab('/', 'Home', 'home', $section === '/') ?>
        <?= $tab('/money', 'Money', 'money', $section === '/money') ?>
        <button type="button" class="tab-add" data-sheet="add-menu" aria-label="Add something"><?= icon('plus') ?></button>
        <?= $tab('/tasks', 'Tasks', 'tasks', $section === '/tasks') ?>
        <?= $tab('/more', 'More', 'more', !in_array($section, $inTabs, true)) ?>
    </nav>
    <?php sheet_open('add-menu', 'Add'); ?>
        <div class="menu-grid">
            <?php foreach ([
                ['/money?add=expense', 'Expense', 'up'], ['/money?add=income', 'Income', 'down'], ['/tasks?add=1', 'Task', 'tasks'],
                ['/rides?add=1', 'Ride day', 'rides'], ['/camping?add=1', 'Camp booking', 'camping'], ['/accounts?add=1', 'Loan or card', 'accounts'],
                ['/bills?add=1', 'Regular bill', 'bills'], ['/goals?add=1', 'Savings goal', 'goals'],
            ] as [$href, $label, $ic]): ?>
                <a href="<?= e(url($href)) ?>"><?= icon($ic) ?><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
        </div>
    <?php sheet_close(); ?>
<?php endif; ?>
</body>
</html>
