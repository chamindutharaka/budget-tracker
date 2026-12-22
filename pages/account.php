<?php
// One loan / pawn / card / lent / investment: create, edit, add entries, close, delete.

/** Which form fields each kind uses, and their labels. */
function account_fields(string $kind): array
{
    $all = [
        'loan'       => ['party' => 'Bank / lender', 'reference' => 'Loan / account no', 'start_date' => 'Loan date', 'interest_rate' => 'Interest rate', 'installment' => 'Monthly installment', 'due_day' => 'Installment due day (1–31)'],
        'friend'     => ['party' => 'Friend', 'start_date' => 'Borrowed on', 'due_date' => 'Pay back by (optional)'],
        'pawn'       => ['party' => 'Pawn shop / bank', 'reference' => 'Pawn ticket no', 'details' => 'Gold items (e.g. chain + 2 rings, 24 g, 22K)', 'start_date' => 'Pawned on', 'interest_rate' => 'Interest rate', 'due_date' => 'Maturity / renewal date'],
        'card'       => ['party' => 'Bank', 'reference' => 'Last 4 digits (optional)', 'credit_limit' => 'Credit limit', 'interest_rate' => 'Interest rate', 'installment' => 'Minimum payment', 'due_day' => 'Payment due day (1–31)'],
        'lent'       => ['party' => 'Person', 'start_date' => 'Lent on', 'interest_rate' => 'Interest rate (optional)', 'due_date' => 'Expected back by'],
        'investment' => ['party' => 'Business / partner', 'start_date' => 'Started on', 'current_value' => 'Current value (optional, your estimate)'],
    ];
    return $all[$kind];
}

function opening_label(string $kind): string
{
    return [
        'loan' => 'Amount you owe now', 'friend' => 'Amount borrowed', 'pawn' => 'Amount received', 'card' => 'Current balance owed',
        'lent' => 'Amount lent', 'investment' => 'Amount invested',
    ][$kind];
}

/** Validate the account form. Returns [data, error]. */
function account_input(array $src, string $kind): array
{
    $fields = account_fields($kind);
    $name = mb_substr(trim((string) ($src['name'] ?? '')), 0, 80);
    $party = mb_substr(trim((string) ($src['party'] ?? '')), 0, 80);
    if ($name === '') {
        $name = $party;
    }
    if ($name === '') {
        return [null, 'Give it a name.'];
    }
    $d = [
        'name' => $name, 'party' => $party ?: null, 'reference' => null, 'details' => null, 'interest_rate' => null,
        'rate_period' => 'year', 'credit_limit_cents' => null, 'installment_cents' => null, 'due_day' => null,
        'due_date' => null, 'start_date' => null, 'current_value_cents' => null,
        'notes' => mb_substr(trim((string) ($src['notes'] ?? '')), 0, 2000) ?: null,
    ];
    if (isset($fields['reference'])) {
        $ref = mb_substr(trim((string) ($src['reference'] ?? '')), 0, 40);
        if ($kind === 'card' && $ref !== '' && !preg_match('/^\d{4}$/', $ref)) {
            return [null, 'For cards, only enter the last 4 digits — never the full card number.'];
        }
        $d['reference'] = $ref ?: null;
    }
    if (isset($fields['details'])) {
        $d['details'] = mb_substr(trim((string) ($src['details'] ?? '')), 0, 300) ?: null;
    }
    if (isset($fields['interest_rate'])) {
        $r = trim((string) ($src['interest_rate'] ?? ''));
        if ($r !== '') {
            if (!is_numeric($r) || (float) $r < 0 || (float) $r > 1000) {
                return [null, 'Interest rate should be a number like 2.5'];
            }
            $d['interest_rate'] = (float) $r;
        }
        $d['rate_period'] = ($src['rate_period'] ?? '') === 'month' ? 'month' : 'year';
    }
    foreach (['credit_limit' => 'credit_limit_cents', 'installment' => 'installment_cents', 'current_value' => 'current_value_cents'] as $f => $col) {
        if (isset($fields[$f]) && trim((string) ($src[$f] ?? '')) !== '') {
            $v = parse_money($src[$f]);
            if ($v === null) {
                return [null, 'Check the "' . $fields[$f] . '" amount.'];
            }
            $d[$col] = $v;
        }
    }
    if (isset($fields['due_day']) && trim((string) ($src['due_day'] ?? '')) !== '') {
        $day = (int) $src['due_day'];
        if ($day < 1 || $day > 31) {
            return [null, 'Due day must be between 1 and 31.'];
        }
        $d['due_day'] = $day;
    }
    foreach (['due_date', 'start_date'] as $f) {
        if (isset($fields[$f]) && trim((string) ($src[$f] ?? '')) !== '') {
            if (!valid_date($src[$f])) {
                return [null, 'Check the date for "' . $fields[$f] . '".'];
            }
            $d[$f] = $src[$f];
        }
    }
    return [$d, null];
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$newKind = $_GET['new'] ?? $_POST['kind'] ?? '';
$account = null;
if ($id) {
    $account = load_accounts(true, $id)[0] ?? null;
    if (!$account) {
        not_found();
    }
} elseif (!isset(ACCOUNT_KINDS[$newKind])) {
    redirect('/accounts');
}
$kind = $account ? $account['kind'] : $newKind;

if (is_post()) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' && !$account) {
        [$d, $err] = account_input($_POST, $kind);
        $opening = trim((string) ($_POST['opening'] ?? '')) === '' ? null : parse_money($_POST['opening']);
        if (!$err && trim((string) ($_POST['opening'] ?? '')) !== '' && $opening === null) {
            $err = 'Check the "' . opening_label($kind) . '" amount.';
        }
        if ($err) {
            flash($err, 'error');
            $_SESSION['old_form'] = $_POST;
            redirect('/account?new=' . $kind);
        }
        db()->beginTransaction();
        q('INSERT INTO accounts (user_id, kind, name, party, reference, details, interest_rate, rate_period, credit_limit_cents,
              installment_cents, due_day, due_date, start_date, current_value_cents, notes)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            uid(), $kind, $d['name'], $d['party'], $d['reference'], $d['details'], $d['interest_rate'], $d['rate_period'],
            $d['credit_limit_cents'], $d['installment_cents'], $d['due_day'], $d['due_date'], $d['start_date'], $d['current_value_cents'], $d['notes'],
        ]);
        $newId = (int) db()->lastInsertId();
        if ($opening) {
            $acc = ['id' => $newId, 'kind' => $kind, 'name' => $d['name']];
            add_account_entry($acc, 'add', $opening, $d['start_date'] ?: today(), 'Opening amount', !empty($_POST['opening_to_money']));
        }
        db()->commit();
        flash(ACCOUNT_KINDS[$kind]['label'] . ' "' . $d['name'] . '" added.');
        redirect('/account?id=' . $newId);
    }

    if ($account) {
        $back = '/account?id=' . $account['id'];

        if ($action === 'update') {
            [$d, $err] = account_input($_POST, $kind);
            if ($err) {
                flash($err, 'error');
                redirect($back . '&edit=1');
            }
            q('UPDATE accounts SET name = ?, party = ?, reference = ?, details = ?, interest_rate = ?, rate_period = ?, credit_limit_cents = ?,
                  installment_cents = ?, due_day = ?, due_date = ?, start_date = ?, current_value_cents = ?, notes = ?
               WHERE id = ? AND user_id = ?', [
                $d['name'], $d['party'], $d['reference'], $d['details'], $d['interest_rate'], $d['rate_period'], $d['credit_limit_cents'],
                $d['installment_cents'], $d['due_day'], $d['due_date'], $d['start_date'], $d['current_value_cents'], $d['notes'],
                $account['id'], uid(),
            ]);
            flash('Details saved.');
        } elseif ($action === 'add_entry') {
            $ek = (string) ($_POST['entry_kind'] ?? '');
            $amount = parse_money($_POST['amount'] ?? '');
            $date = valid_date($_POST['entry_date'] ?? '');
            if (!isset(entry_kinds($kind)[$ek]) || $amount === null || !$date) {
                flash('Enter a valid amount and date.', 'error');
            } else {
                db()->beginTransaction();
                add_account_entry($account, $ek, $amount, $date, mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 200) ?: null, !empty($_POST['to_money']));
                db()->commit();
                flash(entry_kinds($kind)[$ek][0] . ' of ' . money($amount) . ' saved' . (!empty($_POST['to_money']) ? ' (also added to Money).' : '.'));
            }
        } elseif ($action === 'delete_entry') {
            $entry = q('SELECT * FROM account_entries WHERE id = ? AND account_id = ? AND user_id = ?', [(int) ($_POST['entry_id'] ?? 0), $account['id'], uid()])->fetch();
            if ($entry) {
                db()->beginTransaction();
                q('DELETE FROM account_entries WHERE id = ?', [$entry['id']]);
                if ($entry['transaction_id']) {
                    q('DELETE FROM transactions WHERE id = ? AND user_id = ?', [$entry['transaction_id'], uid()]);
                }
                db()->commit();
                flash('Entry deleted' . ($entry['transaction_id'] ? ' (and removed from Money).' : '.'));
            }
        } elseif ($action === 'close' || $action === 'reopen') {
            q('UPDATE accounts SET is_closed = ? WHERE id = ? AND user_id = ?', [$action === 'close' ? 1 : 0, $account['id'], uid()]);
            flash($action === 'close' ? 'Marked as closed / settled.' : 'Reopened.');
        } elseif ($action === 'delete') {
            q('DELETE FROM accounts WHERE id = ? AND user_id = ?', [$account['id'], uid()]);
            flash('"' . $account['name'] . '" deleted. Entries already in Money were kept.');
            redirect('/accounts');
        }
        redirect($back);
    }
    redirect('/accounts');
}

$fields = account_fields($kind);
$entryKinds = entry_kinds($kind);
$editing = !$account || !empty($_GET['edit']);
$old = $_SESSION['old_form'] ?? null;
unset($_SESSION['old_form']);
$form = $account ?: array_merge([
    'name' => '', 'party' => '', 'reference' => '', 'details' => '', 'interest_rate' => null,
    'rate_period' => $kind === 'pawn' ? 'month' : 'year', 'credit_limit_cents' => null, 'installment_cents' => null,
    'due_day' => null, 'due_date' => null, 'start_date' => today(), 'current_value_cents' => null, 'notes' => '',
], $old ? array_intersect_key($old, array_flip(['name', 'party', 'reference', 'details', 'notes', 'start_date', 'due_date', 'rate_period'])) : []);

$entries = [];
if ($account) {
    $entries = q('SELECT * FROM account_entries WHERE account_id = ? ORDER BY entry_date, id', [$account['id']])->fetchAll();
    // Running balance, oldest first, then show newest first.
    $run = 0;
    foreach ($entries as &$e) {
        $amt = (int) $e['amount_cents'];
        $run += in_array($e['kind'], ['add', 'charge'], true) ? $amt : ($e['kind'] === 'reduce' ? -$amt : 0);
        $e['running'] = $run;
    }
    unset($e);
    $entries = array_reverse($entries);
}

$title = $account ? $account['name'] : 'New ' . strtolower(ACCOUNT_KINDS[$kind]['label']);
render('account', compact('account', 'kind', 'fields', 'entryKinds', 'editing', 'form', 'entries', 'old'), $title);
