<?php
if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $err = null;
    if ($action === 'add' || $action === 'update') {
        $bill = $action === 'update' ? find_bill($id) : null;
        if ($action === 'update' && !$bill) {
            not_found();
        }
        $err = save_bill($bill, $_POST);
        if (!$err) {
            flash('Bill saved.');
        }
    } elseif ($action === 'pay') {
        $err = pay_bill($id, (string) ($_POST['due'] ?? ''), $_POST['amount'] ?? '', $_POST['paid_date'] ?? '');
        if (!$err) {
            flash('Recorded in Money.');
        }
    } elseif ($action === 'undo') {
        undo_bill_payment($id);
        flash('Payment removed.');
    } elseif ($action === 'delete') {
        q('DELETE FROM bills WHERE id = ? AND user_id = ?', [$id, uid()]);
        flash('Bill deleted.');
    }
    if ($err) {
        flash($err, 'error');
    }
    redirect('/bills');
}

$bills = load_bills();
$left = bills_left_this_month($bills);
$editing = isset($_GET['edit']) ? find_bill((int) $_GET['edit']) : null;
$paying = isset($_GET['pay']) ? find_bill((int) $_GET['pay']) : null;
$payments = q(
    'SELECT p.*, b.name, b.type FROM bill_payments p JOIN bills b ON b.id = p.bill_id WHERE p.user_id = ? ORDER BY p.paid_date DESC, p.id DESC LIMIT 10',
    [uid()]
)->fetchAll();
$cats = ['expense' => categories_by_use('expense'), 'income' => categories_by_use('income')];
render('bills', compact('bills', 'left', 'editing', 'paying', 'payments', 'cats'), 'Bills');
