<?php
// Small building blocks shared by the views.
declare(strict_types=1);

function icon(string $name): string
{
    static $paths = [
        'home'     => 'M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z',
        'tasks'    => 'M4 6.5l1.5 1.5L8 5M4 16.5L5.5 18 8 15M12 7h8M12 17h8',
        'money'    => 'M4 7h13a3 3 0 0 1 3 3v7a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3zM4 7a3 3 0 0 1 3-3h9v3M16 13.500h.01',
        'budgets'  => 'M12 3a9 9 0 1 0 9 9h-9zM16 3.500A9 9 0 0 1 20.500 8H16z',
        'accounts' => 'M4 10h16M6 10v7M10 10v7M14 10v7M18 10v7M4 20h16M12 4l8 6H4z',
        'rides'    => 'M5 17v2M19 17v2M4 17v-4l2-6.500h12L20 13v4zM4 13h16M7.500 15h.01M16.500 15h.01',
        'camping'  => 'M12 5L3 20h18zM12 5l-1.500-2.500M12 5l1.500-2.500M12 12l-4 8M12 12l4 8',
        'bills'    => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6',
        'goals'    => 'M12 3a9 9 0 1 0 9 9M12 7a5 5 0 1 0 5 5M12 12l8-8M17 4v3h3',
        'search'   => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM16 16l4 4',
        'sun'      => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M19 5l-1.4 1.4M6.4 17.6L5 19',
        'moon'     => 'M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z',
        'auto'     => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 3v18M12 8l5-2M12 12h9M12 16l5 2',
        'settings' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5v4M9 15v4',
        'more'     => 'M5 7h14M5 12h14M5 17h14',
        'plus'     => 'M12 5v14M5 12h14',
        'close'    => 'M6 6l12 12M18 6L6 18',
        'back'     => 'M15 5l-7 7 7 7',
        'next'     => 'M9 5l7 7-7 7',
        'down'     => 'M12 5v14M6 13l6 6 6-6',
        'up'       => 'M12 19V5M6 11l6-6 6 6',
        'trash'    => 'M5 7h14M10 4h4M7 7l1 13h8l1-13',
        'phone'    => 'M6 3h3l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v3a3 3 0 0 1-3 3A15 15 0 0 1 3 6a3 3 0 0 1 3-3z',
        'logout'   => 'M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4M10 8l-4 4 4 4M6 12h10',
        'check'    => 'M5 12.500l4.500 4.500L19 7.500',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . ($paths[$name] ?? '') . '"/></svg>';
}

/** Chosen look: auto (follows the phone), light or dark. Kept per device in a cookie. */
function theme(): string
{
    $t = $_COOKIE['planner_theme'] ?? '';
    return in_array($t, ['light', 'dark'], true) ? $t : 'auto';
}

function set_theme(string $theme): void
{
    $keep = in_array($theme, ['light', 'dark'], true);
    setcookie('planner_theme', $keep ? $theme : '', [
        'expires' => $keep ? time() + 60 * 60 * 24 * 365 : 1, 'path' => (config('base_path') ?: '') . '/',
        'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

/** Asset URL that changes when the file does, so phones never show an old design. */
function asset(string $file): string
{
    return url('/assets/' . $file) . '?v=' . (@filemtime(ROOT . '/public/assets/' . $file) ?: 1);
}

/** Money with a quieter currency label, for large figures. */
function money_big(int $cents): string
{
    $cur = current_user()['currency'] ?? config('currency');
    return ($cents < 0 ? '−' : '') . '<small>' . e($cur) . '</small> ' . number_format(abs($cents) / 100, $cents % 100 ? 2 : 0);
}

/** Start a pop-up sheet. Opens itself when $auto; $return is where closing an edit goes. */
function sheet_open(string $id, string $title, bool $auto = false, string $return = ''): void
{
    echo '<dialog class="sheet" id="' . e($id) . '" aria-labelledby="' . e($id) . '-title"' . ($auto ? ' data-auto' : '')
        . ($return !== '' ? ' data-return="' . e(url($return)) . '"' : '') . '><div class="sheet-head"><h2 id="' . e($id) . '-title">' . e($title)
        . '</h2><button type="button" class="round" data-close aria-label="Close">' . icon('close') . '</button></div>';
}

function sheet_close(): void
{
    echo '</dialog>';
}

function avatar(string $text, ?string $color): string
{
    return '<span class="avatar" style="--c:' . e($color ?: '#7b8494') . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr(trim($text), 0, 1))) . '</span>';
}

function month_nav(string $path, string $month): string
{
    $link = fn(int $by, string $icon, string $label) => '<a class="round" href="' . e(url($path . '?month=' . shift_month($month, $by))) . '" aria-label="' . $label . '">' . icon($icon) . '</a>';
    return '<nav class="month-nav" aria-label="Month">' . $link(-1, 'back', 'Previous month') . '<strong>' . e(month_label($month)) . '</strong>' . $link(1, 'next', 'Next month') . '</nav>';
}

/** Categories, most used first, so the usual ones are quickest to reach. */
function categories_by_use(string $type): array
{
    return q(
        'SELECT c.*, (SELECT COUNT(*) FROM transactions t WHERE t.category_id = c.id) AS uses
         FROM categories c WHERE c.user_id = ? AND c.type = ? ORDER BY uses DESC, c.name',
        [uid(), $type]
    )->fetchAll();
}

/** One date-ordered list of payments due, bills and camps starting soon. */
function coming_up(array $dues, array $bookings, int $days, array $bills = []): array
{
    $items = [];
    foreach ($dues as $d) {
        $items[] = [
            'date' => $d['date'], 'overdue' => $d['overdue'], 'title' => $d['account']['name'], 'what' => $d['what'],
            'amount' => (int) $d['amount'], 'in' => $d['account']['side'] === 'owed', 'href' => '/account?id=' . (int) $d['account']['id'],
        ];
    }
    $limit = date('Y-m-d', strtotime("+$days days"));
    foreach ($bills as $b) {
        if ($b['next_due'] <= $limit) {
            $items[] = [
                'date' => $b['next_due'], 'overdue' => $b['next_due'] < today(), 'title' => $b['name'], 'what' => $b['type'] === 'income' ? 'To receive' : 'Bill',
                'amount' => (int) $b['amount_cents'], 'in' => $b['type'] === 'income', 'href' => '/bills?pay=' . (int) $b['id'],
            ];
        }
    }
    foreach ($bookings as $b) {
        if ($b['is_cancelled'] || $b['start_date'] > $limit || ($b['end_date'] < today() && $b['due'] <= 0)) {
            continue;
        }
        $ended = $b['end_date'] < today();
        $items[] = [
            'date' => $b['start_date'], 'overdue' => $ended, 'title' => $b['customer'],
            'what' => 'Camping' . ($b['due'] ? ' · to collect' : ' · fully paid'),
            'amount' => $b['due'], 'in' => true, 'href' => '/camp?id=' . (int) $b['id'],
        ];
    }
    usort($items, fn($x, $y) => strcmp($x['date'], $y['date']));
    return $items;
}
