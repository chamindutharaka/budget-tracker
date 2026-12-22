<?php
// Loans, gold pawning, credit cards, money lent and business investments.
declare(strict_types=1);

/** side: 'owe' = you owe it, 'owed' = others owe you, 'asset' = money you put in. */
const ACCOUNT_KINDS = [
    'loan'       => ['label' => 'Loan',        'plural' => 'Loans',                 'side' => 'owe',   'party' => 'Bank / lender',          'hint' => 'Bank loans, leasing, personal loans you took'],
    'friend'     => ['label' => 'Friend loan', 'plural' => 'Loans from friends',    'side' => 'owe',   'party' => 'Friend',                 'hint' => 'Small loans you took from friends or family'],
    'pawn'       => ['label' => 'Gold pawn',   'plural' => 'Gold pawning',          'side' => 'owe',   'party' => 'Pawn shop / bank',       'hint' => 'Gold items pawned, with interest and renewal date'],
    'card'       => ['label' => 'Credit card', 'plural' => 'Credit cards',          'side' => 'owe',   'party' => 'Bank',                   'hint' => 'Card balance, limit and payment due day'],
    'lent'       => ['label' => 'Money lent',  'plural' => 'Money lent to others',  'side' => 'owed',  'party' => 'Person',                 'hint' => 'Money other people owe you'],
    'investment' => ['label' => 'Investment',  'plural' => 'Business investments',  'side' => 'asset', 'party' => 'Business / partner',     'hint' => 'Money you put into a business, and what comes back'],
];

/**
 * Entry types available for each account kind:
 * entry kind => [label, Money direction, record in Money by default?]
 */
function entry_kinds(string $accountKind): array
{
    $map = [
        'loan' => [
            'reduce' => ['Installment / payment', 'expense', true],
            'add'    => ['Borrowed more',         'income',  false],
            'charge' => ['Interest / fee added',  'expense', false],
        ],
        'friend' => [
            'reduce' => ['Paid back',     'expense', true],
            'add'    => ['Borrowed more', 'income',  false],
        ],
        'pawn' => [
            'extra'  => ['Interest paid',             'expense', true],
            'reduce' => ['Principal paid / redeemed', 'expense', true],
            'add'    => ['Extra amount taken',        'income',  false],
        ],
        'card' => [
            'add'    => ['Purchase / charge', 'expense', true],
            'reduce' => ['Card payment',      'expense', false],
            'charge' => ['Interest / fee',    'expense', true],
        ],
        'lent' => [
            'reduce' => ['Got money back',    'income',  true],
            'add'    => ['Lent more',         'expense', true],
            'extra'  => ['Interest received', 'income',  true],
        ],
        'investment' => [
            'add'    => ['Invested more',    'expense', true],
            'extra'  => ['Profit received',  'income',  true],
            'reduce' => ['Capital taken out', 'income', true],
        ],
    ];
    return $map[$accountKind] ?? [];
}

/** Category used when an entry is copied into Money. */
function money_category_for(string $accountKind, string $entryKind, string $direction): array
{
    $names = [
        'loan'       => ['income' => 'Borrowed money',      'expense' => 'Loan & pawn payments'],
        'friend'     => ['income' => 'Borrowed money',      'expense' => 'Paid back to friends'],
        'pawn'       => ['income' => 'Borrowed money',      'expense' => 'Loan & pawn payments'],
        'card'       => ['income' => 'Borrowed money',      'expense' => $entryKind === 'reduce' ? 'Credit card payments' : 'Credit card spending'],
        'lent'       => ['income' => 'Repayments received', 'expense' => 'Money lent'],
        'investment' => ['income' => 'Business returns',    'expense' => 'Business investment'],
    ];
    return [$names[$accountKind][$direction], $direction];
}

function get_or_create_category(string $name, string $type): int
{
    $id = q('SELECT id FROM categories WHERE user_id = ? AND name = ? AND type = ?', [uid(), $name, $type])->fetchColumn();
    if ($id) {
        return (int) $id;
    }
    $colors = ['Savings' => '#0d9488', 'From savings' => '#0d9488', 'Camping income' => '#15803d', 'Camping costs' => '#a16207', 'Paid back to friends' => '#ea580c', 'Ride income' => '#16a34a', 'Ride fuel & costs' => '#f97316', 'Loan & pawn payments' => '#dc2626', 'Credit card spending' => '#e11d48', 'Credit card payments' => '#be123c',
               'Money lent' => '#7c3aed', 'Business investment' => '#0369a1', 'Borrowed money' => '#a16207',
               'Repayments received' => '#7c3aed', 'Business returns' => '#0369a1'];
    q('INSERT INTO categories (user_id, name, type, color) VALUES (?, ?, ?, ?)', [uid(), $name, $type, $colors[$name] ?? '#6b7280']);
    return (int) db()->lastInsertId();
}

/** Add an entry to an account, optionally mirroring it in Money. */
function add_account_entry(array $account, string $kind, int $cents, string $date, ?string $note, bool $toMoney): void
{
    $kinds = entry_kinds($account['kind']);
    $txId = null;
    if ($toMoney && isset($kinds[$kind])) {
        [$catName, $type] = money_category_for($account['kind'], $kind, $kinds[$kind][1]);
        $label = $kinds[$kind][0] . ' · ' . $account['name'] . ($note ? ' — ' . $note : '');
        q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
            uid(), get_or_create_category($catName, $type), $cents, $type, mb_substr($label, 0, 200), $date,
        ]);
        $txId = (int) db()->lastInsertId();
    }
    q('INSERT INTO account_entries (user_id, account_id, kind, amount_cents, entry_date, note, transaction_id) VALUES (?, ?, ?, ?, ?, ?, ?)', [
        uid(), $account['id'], $kind, $cents, $date, $note, $txId,
    ]);
}

/** All accounts of the user with balances and derived numbers. */
function load_accounts(bool $includeClosed = true, ?int $onlyId = null): array
{
    $sql = "SELECT a.*,
                COALESCE(SUM(CASE WHEN e.kind IN ('add', 'charge') THEN e.amount_cents WHEN e.kind = 'reduce' THEN -e.amount_cents END), 0) AS balance,
                COALESCE(SUM(CASE WHEN e.kind = 'add'    THEN e.amount_cents END), 0) AS total_add,
                COALESCE(SUM(CASE WHEN e.kind = 'reduce' THEN e.amount_cents END), 0) AS total_reduce,
                COALESCE(SUM(CASE WHEN e.kind = 'charge' THEN e.amount_cents END), 0) AS total_charge,
                COALESCE(SUM(CASE WHEN e.kind = 'extra'  THEN e.amount_cents END), 0) AS total_extra
            FROM accounts a
            LEFT JOIN account_entries e ON e.account_id = a.id
            WHERE a.user_id = ?" . ($includeClosed ? '' : ' AND a.is_closed = 0') . ($onlyId ? ' AND a.id = ?' : '') . "
            GROUP BY a.id
            ORDER BY a.is_closed, a.name COLLATE NOCASE";
    $params = $onlyId ? [uid(), $onlyId] : [uid()];
    $rows = q($sql, $params)->fetchAll();

    // Entries are only needed for interest estimates (pawn / lent with a rate).
    $needEntries = array_filter($rows, fn($a) => in_array($a['kind'], ['pawn', 'lent'], true) && (float) $a['interest_rate'] > 0);
    $entriesBy = [];
    if ($needEntries) {
        $ids = array_values(array_map(fn($a) => (int) $a['id'], $needEntries)); // PDO needs keys 0,1,2…
        $in = implode(',', array_fill(0, count($ids), '?'));
        foreach (q("SELECT * FROM account_entries WHERE account_id IN ($in) ORDER BY entry_date, id", $ids)->fetchAll() as $e) {
            $entriesBy[$e['account_id']][] = $e;
        }
    }

    foreach ($rows as &$a) {
        $a['balance'] = (int) $a['balance'];
        $a['accrued'] = isset($entriesBy[$a['id']]) ? accrued_interest($a, $entriesBy[$a['id']]) : 0;
        $a['next_due'] = next_due_date($a);
        $a['side'] = ACCOUNT_KINDS[$a['kind']]['side'];
    }
    unset($a);
    return $rows;
}

/** Simple-interest estimate on the running balance, minus interest already paid. */
function accrued_interest(array $a, array $entries): int
{
    $rate = (float) $a['interest_rate'];
    if ($rate <= 0 || $a['is_closed']) {
        return 0;
    }
    $daily = $a['rate_period'] === 'month' ? $rate / 100 * 12 / 365 : $rate / 100 / 365;
    $balance = 0;
    $accrued = 0.0;
    $prev = null;
    foreach ($entries as $e) {
        if ($prev !== null) {
            $accrued += max(0, $balance) * $daily * days_between($prev, $e['entry_date']);
        }
        $prev = $e['entry_date'];
        $amt = (int) $e['amount_cents'];
        switch ($e['kind']) {
            case 'add':
            case 'charge':
                $balance += $amt;
                break;
            case 'reduce':
                $balance -= $amt;
                break;
            case 'extra':
                $accrued = max(0.0, $accrued - $amt);
                break;
        }
    }
    if ($prev !== null) {
        $accrued += max(0, $balance) * $daily * days_between($prev, today());
    }
    return (int) round($accrued);
}

function days_between(string $from, string $to): int
{
    return max(0, (int) round((strtotime($to) - strtotime($from)) / 86400));
}

/** Next payment / maturity date, or null. */
function next_due_date(array $a): ?string
{
    if ($a['is_closed'] || $a['balance'] <= 0) {
        return null;
    }
    if (in_array($a['kind'], ['pawn', 'lent', 'friend'], true)) {
        return $a['due_date'] ?: null;
    }
    if (in_array($a['kind'], ['loan', 'card'], true) && $a['due_day']) {
        $day = (int) $a['due_day'];
        $candidate = date_for_day(date('Y-m'), $day);
        if ($candidate < today()) {
            $candidate = date_for_day(shift_month(date('Y-m'), 1), $day);
        }
        return $candidate;
    }
    return null;
}

/** Day N of a month, clamped to the month's length (e.g. 31 -> Feb 28). */
function date_for_day(string $month, int $day): string
{
    $last = (int) (new DateTime($month . '-01'))->format('t');
    return $month . '-' . str_pad((string) min($day, $last), 2, '0', STR_PAD_LEFT);
}

/** Totals for the summary cards. */
function account_totals(array $accounts): array
{
    $t = ['owe' => 0, 'owed' => 0, 'invested' => 0, 'value' => 0, 'interest_due' => 0];
    foreach ($accounts as $a) {
        if ($a['is_closed']) {
            continue;
        }
        if ($a['side'] === 'owe') {
            $t['owe'] += max(0, $a['balance']);
            $t['interest_due'] += $a['kind'] === 'pawn' ? $a['accrued'] : 0;
        } elseif ($a['side'] === 'owed') {
            $t['owed'] += max(0, $a['balance']);
        } else {
            $t['invested'] += max(0, $a['balance']);
            $t['value'] += $a['current_value_cents'] !== null ? (int) $a['current_value_cents'] : max(0, $a['balance']);
        }
    }
    $t['net'] = $t['owed'] + $t['value'] - $t['owe'] - $t['interest_due'];
    return $t;
}

/** Payments / maturities that are overdue or due within $days days. */
function upcoming_dues(array $accounts, int $days = 14): array
{
    $limit = date('Y-m-d', strtotime("+$days days"));
    $out = [];
    foreach ($accounts as $a) {
        if (!$a['next_due'] || $a['next_due'] > $limit) {
            continue;
        }
        switch ($a['kind']) {
            case 'loan':
                $what = 'Installment';
                $amount = (int) $a['installment_cents'] ?: null;
                break;
            case 'card':
                $what = 'Card payment';
                $amount = (int) $a['installment_cents'] ?: $a['balance'];
                break;
            case 'friend':
                $what = 'Pay back';
                $amount = $a['balance'];
                break;
            case 'pawn':
                $what = 'Pawn renewal / redeem';
                $amount = $a['balance'] + $a['accrued'];
                break;
            default:
                $what = 'Expected back';
                $amount = $a['balance'] + $a['accrued'];
        }
        $out[] = ['account' => $a, 'what' => $what, 'amount' => $amount, 'date' => $a['next_due'], 'overdue' => $a['next_due'] < today()];
    }
    usort($out, fn($x, $y) => strcmp($x['date'], $y['date']));
    return $out;
}

/** Investment gain: value now + everything taken out - everything put in. */
function investment_gain(array $a): ?int
{
    if ($a['current_value_cents'] === null) {
        return null;
    }
    return (int) $a['current_value_cents'] + (int) $a['total_reduce'] + (int) $a['total_extra'] - (int) $a['total_add'];
}

/** One short line describing an account, for lists. */
function account_meta(array $a): string
{
    $bits = [];
    $due = $a['next_due'] ? ($a['next_due'] < today() ? 'overdue since ' : 'due ') . nice_date($a['next_due']) : null;
    switch ($a['kind']) {
        case 'loan':
            if ($a['installment_cents']) $bits[] = 'Installment ' . money((int) $a['installment_cents']);
            if ($due) $bits[] = $due;
            break;
        case 'friend':
            if ((int) $a['total_reduce']) $bits[] = 'paid back ' . money((int) $a['total_reduce']);
            if ($due) $bits[] = $due;
            break;
        case 'pawn':
            if ($a['details']) $bits[] = $a['details'];
            if ($a['accrued']) $bits[] = 'est. interest ' . money($a['accrued']);
            if ($due) $bits[] = $due;
            break;
        case 'card':
            if ($a['credit_limit_cents']) $bits[] = round(max(0, $a['balance']) / (int) $a['credit_limit_cents'] * 100) . '% of ' . money((int) $a['credit_limit_cents']) . ' limit';
            if ($due) $bits[] = 'payment ' . $due;
            break;
        case 'lent':
            if ((int) $a['total_reduce']) $bits[] = 'got back ' . money((int) $a['total_reduce']);
            if ($a['accrued']) $bits[] = 'est. interest ' . money($a['accrued']);
            if ($due) $bits[] = 'expected ' . preg_replace('/^due /', '', $due);
            break;
        case 'investment':
            if ((int) $a['total_extra']) $bits[] = 'profit ' . money((int) $a['total_extra']);
            $gain = investment_gain($a);
            if ($gain !== null) $bits[] = 'value ' . money((int) $a['current_value_cents']) . ' (' . ($gain >= 0 ? '+' : '') . money($gain) . ')';
            break;
    }
    if ($a['is_closed']) {
        array_unshift($bits, 'Closed');
    }
    return implode(' · ', $bits);
}

function rate_label(array $a): string
{
    if ((float) $a['interest_rate'] <= 0) {
        return '';
    }
    return rtrim(rtrim(number_format((float) $a['interest_rate'], 2), '0'), '.') . '% per ' . $a['rate_period'];
}
