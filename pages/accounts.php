<?php
// Overview of loans, pawning, cards, money lent and investments.
$showClosed = !empty($_GET['closed']);
$accounts = load_accounts(true);
$totals = account_totals($accounts);
$dues = upcoming_dues($accounts, 30);

$groups = [];
foreach (ACCOUNT_KINDS as $kind => $_) {
    $groups[$kind] = ['open' => [], 'closed' => []];
}
foreach ($accounts as $a) {
    $groups[$a['kind']][$a['is_closed'] ? 'closed' : 'open'][] = $a;
}
$closedCount = count(array_filter($accounts, fn($a) => $a['is_closed']));

render('accounts', compact('accounts', 'totals', 'dues', 'groups', 'showClosed', 'closedCount'), 'Accounts');
