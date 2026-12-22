<?php
// Part-time driving (Uber, PickMe...): earnings, fuel, costs and real profit.
const RIDE_PLATFORMS = ['PickMe', 'Uber', 'Other'];

$month = valid_month($_GET['month'] ?? '') ?? date('Y-m');

/** Validate the ride form. Returns [data, error]. */
function ride_input(array $src): array
{
    $date = valid_date($src['ride_date'] ?? '');
    if (!$date) {
        return [null, 'That date is not valid.'];
    }
    $d = ['ride_date' => $date, 'platform' => in_array($src['platform'] ?? '', RIDE_PLATFORMS, true) ? $src['platform'] : 'Other'];

    foreach (['fares' => 'Earned', 'commission' => 'App commission', 'fuel' => 'Fuel', 'other' => 'Other costs'] as $f => $label) {
        $raw = trim((string) ($src[$f] ?? ''));
        $cents = $raw === '' || preg_match('/^0+(\.0{1,2})?$/', $raw) ? 0 : parse_money($raw);
        if ($cents === null) {
            return [null, 'Check the "' . $label . '" amount.'];
        }
        $d[$f . '_cents'] = $cents;
    }
    if ($d['fares_cents'] === 0) {
        return [null, 'Enter how much you earned.'];
    }
    if ($d['commission_cents'] >= $d['fares_cents']) {
        return [null, 'App commission must be less than what you earned.'];
    }

    foreach (['trips' => ['Trips', 500], 'km' => ['Km', 5000], 'hours' => ['Hours', 24]] as $f => [$label, $max]) {
        $raw = trim((string) ($src[$f] ?? ''));
        if ($raw === '') {
            $d[$f] = null;
            continue;
        }
        $pattern = $f === 'trips' ? '/^\d{1,3}$/' : '/^\d{1,4}(\.\d{1,2})?$/';
        if (!preg_match($pattern, $raw) || (float) $raw > $max) {
            return [null, "$label should be a number up to $max."];
        }
        $d[$f] = $f === 'trips' ? (int) $raw : (float) $raw;
    }
    $d['note'] = mb_substr(trim((string) ($src['note'] ?? '')), 0, 200) ?: null;
    return [$d, null];
}

/** Remove a ride's copies in Money. */
function clear_ride_money(array $ride): void
{
    foreach (['income_tx_id', 'cost_tx_id'] as $col) {
        if ($ride[$col]) {
            q('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$ride[$col], uid()]);
        }
    }
}

/** Copy a ride into Money: income after commission, and fuel + other costs. Returns [incomeId, costId]. */
function add_ride_money(array $d): array
{
    $ids = [];
    foreach ([
        ['Ride income', 'income', $d['fares_cents'] - $d['commission_cents']],
        ['Ride fuel & costs', 'expense', $d['fuel_cents'] + $d['other_cents']],
    ] as [$category, $type, $cents]) {
        if ($cents <= 0) {
            $ids[] = null;
            continue;
        }
        q('INSERT INTO transactions (user_id, category_id, amount_cents, type, note, tx_date) VALUES (?, ?, ?, ?, ?, ?)', [
            uid(), get_or_create_category($category, $type), $cents, $type,
            mb_substr($d['platform'] . ' rides' . ($d['note'] ? ' — ' . $d['note'] : ''), 0, 200), $d['ride_date'],
        ]);
        $ids[] = (int) db()->lastInsertId();
    }
    return $ids;
}

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $ride = q('SELECT * FROM rides WHERE id = ? AND user_id = ?', [(int) ($_POST['id'] ?? 0), uid()])->fetch() ?: null;

    if ($action === 'add' || ($action === 'update' && $ride)) {
        [$d, $err] = ride_input($_POST);
        if ($err) {
            flash($err, 'error');
            redirect('/rides?month=' . $month . ($ride ? '&edit=' . (int) $ride['id'] : ''));
        }
        db()->beginTransaction();
        if ($ride) {
            clear_ride_money($ride);
        }
        [$incomeId, $costId] = !empty($_POST['to_money']) ? add_ride_money($d) : [null, null];
        $values = [
            $d['ride_date'], $d['platform'], $d['fares_cents'], $d['commission_cents'], $d['fuel_cents'], $d['other_cents'],
            $d['trips'], $d['km'], $d['hours'], $d['note'], $incomeId, $costId,
        ];
        if ($ride) {
            q('UPDATE rides SET ride_date = ?, platform = ?, fares_cents = ?, commission_cents = ?, fuel_cents = ?, other_cents = ?,
                  trips = ?, km = ?, hours = ?, note = ?, income_tx_id = ?, cost_tx_id = ? WHERE id = ? AND user_id = ?',
                array_merge($values, [$ride['id'], uid()]));
        } else {
            q('INSERT INTO rides (ride_date, platform, fares_cents, commission_cents, fuel_cents, other_cents,
                  trips, km, hours, note, income_tx_id, cost_tx_id, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge($values, [uid()]));
        }
        db()->commit();
        $profit = $d['fares_cents'] - $d['commission_cents'] - $d['fuel_cents'] - $d['other_cents'];
        flash('Rides saved. Profit: ' . money($profit) . '.');
        $month = substr($d['ride_date'], 0, 7);
    } elseif ($action === 'delete' && $ride) {
        db()->beginTransaction();
        clear_ride_money($ride);
        q('DELETE FROM rides WHERE id = ? AND user_id = ?', [$ride['id'], uid()]);
        db()->commit();
        flash('Ride day deleted.');
    }
    redirect('/rides?month=' . $month);
}

$rides = q(
    'SELECT *, fares_cents - commission_cents AS net_cents, fuel_cents + other_cents AS cost_cents,
            fares_cents - commission_cents - fuel_cents - other_cents AS profit_cents
     FROM rides WHERE user_id = ? AND substr(ride_date, 1, 7) = ? ORDER BY ride_date DESC, id DESC',
    [uid(), $month]
)->fetchAll();

$sum = ['net' => 0, 'cost' => 0, 'profit' => 0, 'trips' => 0, 'km' => 0.0, 'hours' => 0.0, 'km_profit' => 0, 'hour_profit' => 0];
$byPlatform = [];
foreach ($rides as $r) {
    $sum['net'] += (int) $r['net_cents'];
    $sum['cost'] += (int) $r['cost_cents'];
    $sum['profit'] += (int) $r['profit_cents'];
    $sum['trips'] += (int) $r['trips'];
    // Averages only use the days where km / hours were filled in.
    if ((float) $r['km'] > 0) {
        $sum['km'] += (float) $r['km'];
        $sum['km_profit'] += (int) $r['profit_cents'];
    }
    if ((float) $r['hours'] > 0) {
        $sum['hours'] += (float) $r['hours'];
        $sum['hour_profit'] += (int) $r['profit_cents'];
    }
    $byPlatform[$r['platform']] = ($byPlatform[$r['platform']] ?? 0) + (int) $r['profit_cents'];
}
arsort($byPlatform);

$editing = null;
if (isset($_GET['edit'])) {
    $editing = q('SELECT * FROM rides WHERE id = ? AND user_id = ?', [(int) $_GET['edit'], uid()])->fetch() ?: null;
}
$lastPlatform = q('SELECT platform FROM rides WHERE user_id = ? ORDER BY id DESC LIMIT 1', [uid()])->fetchColumn() ?: RIDE_PLATFORMS[0];

render('rides', compact('month', 'rides', 'sum', 'byPlatform', 'editing', 'lastPlatform'), 'Rides');
