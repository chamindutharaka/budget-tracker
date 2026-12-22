<?php
$month = valid_month($_GET['month'] ?? '') ?? date('Y-m');

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_booking') {
        [$d, $err] = booking_input($_POST);
        $rawAdvance = trim((string) ($_POST['advance'] ?? ''));
        $advance = $rawAdvance === '' || $rawAdvance === '0' ? null : parse_money($rawAdvance);
        if (!$err && $rawAdvance !== '' && $rawAdvance !== '0' && $advance === null) {
            $err = 'Check the advance amount.';
        }
        if ($err) {
            flash($err, 'error');
            redirect('/camping?add=1');
        }
        db()->beginTransaction();
        q('INSERT INTO camp_bookings (customer, phone, package, start_date, end_date, people, price_cents, note, user_id)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($d, [uid()]));
        $id = (int) db()->lastInsertId();
        if ($advance) {
            add_camp_entry(['id' => $id, 'customer' => $d[0]], 'payment', 'Advance', $advance, today(), null, true);
        }
        db()->commit();
        flash('Booking saved.');
        redirect('/camp?id=' . $id);
    } elseif ($action === 'add_entry') {
        if ($err = save_camp_entry(null, $_POST)) {
            flash($err, 'error');
        }
    } elseif ($action === 'delete_entry') {
        delete_camp_entry((int) ($_POST['entry_id'] ?? 0));
    }
    redirect('/camping?month=' . $month);
}

$upcoming = $unpaid = $past = [];
foreach (load_bookings() as $b) {
    if (!$b['is_cancelled'] && $b['end_date'] >= today()) {
        $upcoming[] = $b;
    } elseif ($b['due'] > 0) {
        $unpaid[] = $b;
    } elseif (substr($b['start_date'], 0, 7) === $month) {
        $past[] = $b;
    }
}
$past = array_reverse($past);
$toCollect = array_sum(array_column(array_merge($upcoming, $unpaid), 'due'));
$totals = camp_month($month);
$costs = q('SELECT * FROM camp_entries WHERE user_id = ? AND booking_id IS NULL AND substr(entry_date, 1, 7) = ? ORDER BY entry_date DESC, id DESC', [uid(), $month])->fetchAll();

render('camping', compact('month', 'upcoming', 'unpaid', 'past', 'toCollect', 'totals', 'costs'), 'Camping');
