<header class="head"><h1>More</h1></header>
<?php $return = '/more'; include ROOT . '/views/_theme.php'; ?>
<ul class="list">
    <?php foreach ([
        ['/bills', 'Bills', 'Rent, electricity, salary and more', 'bills'], ['/goals', 'Savings goals', 'What you are saving for', 'goals'],
        ['/accounts', 'Loans & accounts', 'Loans, friends, gold, cards, investments', 'accounts'], ['/camping', 'Camping', 'Bookings, payments and costs', 'camping'],
        ['/rides', 'Rides', 'Uber and PickMe profit', 'rides'], ['/budgets', 'Budgets', 'Monthly limits and categories', 'budgets'],
        ['/settings', 'Settings', 'Password, currency and backup', 'settings'],
    ] as [$href, $label, $about, $ic]): ?>
        <li><a class="row" href="<?= e(url($href)) ?>"><span class="avatar" style="--c:#3350e8"><?= icon($ic) ?></span><span class="row-main"><span class="t"><?= e($label) ?></span><span class="s"><?= e($about) ?></span></span></a></li>
    <?php endforeach; ?>
</ul>
<form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-block"><?= icon('logout') ?>Log out</button></form>
