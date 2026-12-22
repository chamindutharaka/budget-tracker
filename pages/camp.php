<?php
// One camping booking.
$booking = load_bookings((int) ($_GET['id'] ?? 0) ?: -1)[0] ?? null;
if (!$booking) {
    not_found();
}
$back = '/camp?id=' . (int) $booking['id'];

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        [$d, $err] = booking_input($_POST);
        if ($err) {
            flash($err, 'error');
        } else {
            q('UPDATE camp_bookings SET customer = ?, phone = ?, package = ?, start_date = ?, end_date = ?, people = ?, price_cents = ?, note = ?
               WHERE id = ? AND user_id = ?', array_merge($d, [$booking['id'], uid()]));
            flash('Booking updated.');
        }
    } elseif ($action === 'add_entry') {
        if ($err = save_camp_entry($booking, $_POST)) {
            flash($err, 'error');
        }
    } elseif ($action === 'delete_entry') {
        delete_camp_entry((int) ($_POST['entry_id'] ?? 0));
    } elseif ($action === 'cancel' || $action === 'restore') {
        q('UPDATE camp_bookings SET is_cancelled = ? WHERE id = ? AND user_id = ?', [$action === 'cancel' ? 1 : 0, $booking['id'], uid()]);
        flash($action === 'cancel' ? 'Booking cancelled.' : 'Booking restored.');
    } elseif ($action === 'delete') {
        db()->beginTransaction();
        q('DELETE FROM transactions WHERE user_id = ? AND id IN (SELECT transaction_id FROM camp_entries WHERE booking_id = ?)', [uid(), $booking['id']]);
        q('DELETE FROM camp_bookings WHERE id = ? AND user_id = ?', [$booking['id'], uid()]);
        db()->commit();
        flash('Booking deleted.');
        redirect('/camping');
    }
    redirect($back);
}

$entries = q('SELECT * FROM camp_entries WHERE booking_id = ? ORDER BY entry_date DESC, id DESC', [$booking['id']])->fetchAll();
render('camp', compact('booking', 'entries'), $booking['customer']);
