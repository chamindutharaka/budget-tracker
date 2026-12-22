<?php
$info = ACCOUNT_KINDS[$kind];
$isPerson = in_array($kind, ['lent', 'friend'], true); // named after the person
$moneyField = fn($cents) => $cents !== null && $cents !== '' ? money_input((int) $cents) : '';
$val = function (string $f) use ($form, $moneyField) {
    switch ($f) {
        case 'credit_limit':  return $moneyField($form['credit_limit_cents']);
        case 'installment':   return $moneyField($form['installment_cents']);
        case 'current_value': return $moneyField($form['current_value_cents']);
        case 'interest_rate': return $form['interest_rate'] !== null && $form['interest_rate'] !== '' ? rtrim(rtrim(number_format((float) $form['interest_rate'], 4, '.', ''), '0'), '.') : '';
        default:              return (string) ($form[$f] ?? '');
    }
};
?>
<div class="page-head">
    <div>
        <a class="link small" href="<?= e(url('/accounts')) ?>">← Accounts</a>
        <h1><?= e($account ? $account['name'] : 'New ' . strtolower($info['label'])) ?></h1>
        <?php if ($account): ?>
            <p class="muted">
                <?= e($info['label']) ?><?= $account['party'] && $account['party'] !== $account['name'] ? ' · ' . e($account['party']) : '' ?>
                <?= $account['reference'] ? ' · ' . ($kind === 'card' ? '•••• ' : '#') . e($account['reference']) : '' ?>
                <?= rate_label($account) ? ' · ' . e(rate_label($account)) : '' ?>
                <?php if ($account['is_closed']): ?><span class="pill">Closed</span><?php endif; ?>
            </p>
        <?php else: ?>
            <p class="muted"><?= e($info['hint']) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($account && !$editing): ?>
        <a class="btn btn-small" href="<?= e(url('/account?id=' . (int) $account['id'] . '&edit=1')) ?>">Edit details</a>
    <?php endif; ?>
</div>

<?php if ($editing): ?>
    <section class="card form-card">
        <form method="post" action="<?= e(url('/account' . ($account ? '?id=' . (int) $account['id'] : ''))) ?>" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $account ? 'update' : 'create' ?>">
            <input type="hidden" name="kind" value="<?= e($kind) ?>">
            <?php if ($account): ?><input type="hidden" name="id" value="<?= (int) $account['id'] ?>"><?php endif; ?>

            <div class="form-row">
                <label><span>Name <?= $isPerson ? '<span class="muted">(optional, e.g. "Bike loan")</span>' : '' ?></span>
                    <input type="text" name="name" value="<?= e($form['name']) ?>" maxlength="80" <?= $isPerson ? '' : 'required' ?>
                           placeholder="<?= e(['loan' => 'e.g. Personal loan', 'pawn' => 'e.g. Gold chain', 'card' => 'e.g. Visa card', 'lent' => '', 'friend' => '', 'investment' => 'e.g. Grocery shop'][$kind]) ?>" autofocus>
                </label>
                <label><?= e($fields['party']) ?>
                    <input type="text" name="party" value="<?= e($form['party']) ?>" maxlength="80" <?= $isPerson ? 'required' : '' ?>>
                </label>
            </div>

            <?php if (!$account): ?>
                <div class="form-row">
                    <label><?= e(opening_label($kind)) ?>
                        <input type="text" name="opening" inputmode="decimal" placeholder="0.00" autocomplete="off">
                    </label>
                    <div class="hint-box small muted">
                        <?= $kind === 'loan' ? 'Took the loan a while ago? Enter what you still owe today.' : ($kind === 'card' ? 'What you owe on the card right now.' : 'You can add more entries later.') ?>
                    </div>
                </div>
                <label class="check-label">
                    <input type="checkbox" name="opening_to_money" value="1" <?= in_array($kind, ['lent', 'investment'], true) ? 'checked' : '' ?>>
                    <span>Also add this to Money <span class="muted">(as <?= in_array($kind, ['lent', 'investment'], true) ? 'an expense' : 'income' ?> on that date)</span></span>
                </label>
            <?php endif; ?>

            <?php
            $rest = array_diff_key($fields, ['party' => 1]);
            $chunks = array_chunk($rest, 2, true);
            foreach ($chunks as $chunk): ?>
                <div class="form-row">
                    <?php foreach ($chunk as $f => $label): ?>
                        <label><?= e($label) ?>
                            <?php if ($f === 'interest_rate'): ?>
                                <span class="inline-form no-gap">
                                    <input type="text" name="interest_rate" inputmode="decimal" value="<?= e($val($f)) ?>" placeholder="<?= $kind === 'pawn' ? 'e.g. 2' : 'e.g. 14' ?>" autocomplete="off">
                                    <select name="rate_period" aria-label="Rate period">
                                        <option value="year" <?= $form['rate_period'] === 'year' ? 'selected' : '' ?>>% / year</option>
                                        <option value="month" <?= $form['rate_period'] === 'month' ? 'selected' : '' ?>>% / month</option>
                                    </select>
                                </span>
                            <?php elseif (in_array($f, ['start_date', 'due_date'], true)): ?>
                                <input type="date" name="<?= e($f) ?>" value="<?= e($val($f)) ?>">
                            <?php elseif ($f === 'due_day'): ?>
                                <input type="number" name="due_day" min="1" max="31" value="<?= e($val($f)) ?>" placeholder="e.g. 25">
                            <?php elseif (in_array($f, ['credit_limit', 'installment', 'current_value'], true)): ?>
                                <input type="text" name="<?= e($f) ?>" inputmode="decimal" value="<?= e($val($f)) ?>" placeholder="0.00" autocomplete="off">
                            <?php elseif ($f === 'reference' && $kind === 'card'): ?>
                                <input type="text" name="reference" value="<?= e($val($f)) ?>" inputmode="numeric" pattern="\d{4}" maxlength="4" autocomplete="off">
                            <?php else: ?>
                                <input type="text" name="<?= e($f) ?>" value="<?= e($val($f)) ?>" maxlength="<?= $f === 'details' ? 300 : 40 ?>">
                            <?php endif; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <label><span>Notes <span class="muted">(optional)</span></span>
                <textarea name="notes" rows="2" maxlength="2000"><?= e($form['notes']) ?></textarea>
            </label>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary"><?= $account ? 'Save details' : 'Add ' . strtolower($info['label']) ?></button>
                <a class="btn" href="<?= e(url($account ? '/account?id=' . (int) $account['id'] : '/accounts')) ?>">Cancel</a>
            </div>
        </form>
    </section>
<?php else:
    $a = $account;
    $bal = max(0, $a['balance']);
    $stats = [];
    switch ($kind) {
        case 'loan':
            $stats[] = ['Still owe', money($bal), 'neg'];
            if ($a['installment_cents']) {
                $stats[] = ['Installment', money((int) $a['installment_cents']), ''];
                $stats[] = ['Months left (approx.)', $bal ? (string) ceil($bal / (int) $a['installment_cents']) : '0', ''];
            }
            $stats[] = ['Paid so far', money((int) $a['total_reduce']), 'pos'];
            if ((int) $a['total_charge']) $stats[] = ['Interest / fees added', money((int) $a['total_charge']), ''];
            break;
        case 'friend':
            $stats[] = ['Still owe', money($bal), 'neg'];
            $stats[] = ['Paid back so far', money((int) $a['total_reduce']), 'pos'];
            if ($a['due_date']) $stats[] = ['Pay back by', nice_date($a['due_date']), $a['due_date'] < today() && $bal ? 'neg' : ''];
            break;
        case 'pawn':
            $stats[] = ['Principal owed', money($bal), 'neg'];
            if ((float) $a['interest_rate'] > 0) {
                $stats[] = ['Interest due (est.)', money($a['accrued']), 'neg'];
                $stats[] = ['To redeem today (est.)', money($bal + $a['accrued']), ''];
            }
            $stats[] = ['Interest paid so far', money((int) $a['total_extra']), ''];
            if ($a['due_date']) {
                $days = (int) round((strtotime($a['due_date']) - strtotime(today())) / 86400);
                $stats[] = ['Maturity', nice_date($a['due_date']) . ($bal ? ($days < 0 ? ' (' . -$days . ' days overdue)' : " ($days days left)") : ''), $days < 0 && $bal ? 'neg' : ''];
            }
            break;
        case 'card':
            $stats[] = ['Balance owed', money($bal), 'neg'];
            if ($a['credit_limit_cents']) {
                $stats[] = ['Available', money(max(0, (int) $a['credit_limit_cents'] - $bal)), 'pos'];
                $stats[] = ['Limit used', round($bal / (int) $a['credit_limit_cents'] * 100) . '% of ' . money((int) $a['credit_limit_cents']), ''];
            }
            if ($a['installment_cents']) $stats[] = ['Minimum payment', money((int) $a['installment_cents']), ''];
            if ((int) $a['total_charge']) $stats[] = ['Interest / fees so far', money((int) $a['total_charge']), ''];
            break;
        case 'lent':
            $stats[] = ['Still owed to you', money($bal), 'pos'];
            $stats[] = ['Got back so far', money((int) $a['total_reduce']), ''];
            if ((float) $a['interest_rate'] > 0) $stats[] = ['Interest due (est.)', money($a['accrued']), 'pos'];
            if ((int) $a['total_extra']) $stats[] = ['Interest received', money((int) $a['total_extra']), 'pos'];
            if ($a['due_date']) $stats[] = ['Expected back', nice_date($a['due_date']), $a['due_date'] < today() && $bal ? 'neg' : ''];
            break;
        case 'investment':
            $gain = investment_gain($a);
            $stats[] = ['Capital in business', money($a['balance']), ''];
            $stats[] = ['Total invested', money((int) $a['total_add']), ''];
            $stats[] = ['Profit received', money((int) $a['total_extra']), 'pos'];
            if ((int) $a['total_reduce']) $stats[] = ['Capital taken out', money((int) $a['total_reduce']), ''];
            if ($gain !== null) {
                $stats[] = ['Current value', money((int) $a['current_value_cents']), ''];
                $roi = (int) $a['total_add'] ? ' (' . round($gain / (int) $a['total_add'] * 100, 1) . '%)' : '';
                $stats[] = ['Overall gain', ($gain >= 0 ? '+' : '') . money($gain) . $roi, $gain >= 0 ? 'pos' : 'neg'];
            } else {
                $net = (int) $a['total_extra'] + (int) $a['total_reduce'] - (int) $a['total_add'];
                $stats[] = ['Cash back vs put in', ($net >= 0 ? '+' : '') . money($net), $net >= 0 ? 'pos' : 'neg'];
            }
            break;
    }
    if ($a['next_due'] && in_array($kind, ['loan', 'card'], true)) {
        $stats[] = ['Next payment', nice_date($a['next_due']), ''];
    }
    $tips = [
        'loan' => 'Installments are added to Money as expenses by default, so they show in your monthly spending.',
        'friend' => 'Paying back a part? Add what you paid; the rest stays as the balance.',
        'pawn' => 'Paying only interest to renew? Use “Interest paid” — the principal stays the same. Interest is an estimate; your pawn receipt is the final word.',
        'card' => 'Card purchases go to Money as spending; card payments don\'t by default, so nothing is counted twice.',
        'lent' => 'Money going out and coming back is added to Money by default.',
        'investment' => 'Update “Current value” under Edit details now and then to see your real gain.',
    ];
    $firstKind = array_key_first($entryKinds);
?>
    <section class="stats acc-stats">
        <?php foreach ($stats as [$label, $value, $cls]): ?>
            <div class="stat"><span class="stat-label"><?= e($label) ?></span><span class="stat-value <?= e($cls) ?>"><?= e($value) ?></span></div>
        <?php endforeach; ?>
    </section>

    <?php if ($a['details'] || $a['notes'] || $a['start_date']): ?>
        <p class="muted small acc-notes">
            <?= $a['start_date'] ? 'Since ' . e(nice_date($a['start_date'])) : '' ?>
            <?= $a['details'] ? ' · ' . e($a['details']) : '' ?>
            <?= $a['notes'] ? '<br>' . nl2br(e($a['notes'])) : '' ?>
        </p>
    <?php endif; ?>

    <div class="grid-2 tasks-layout">
        <section class="card">
            <h2>Add entry</h2>
            <form method="post" action="<?= e(url('/account?id=' . (int) $a['id'])) ?>" class="stack-form" data-entry-form>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_entry">
                <fieldset class="seg">
                    <legend class="sr-only">Type</legend>
                    <?php foreach ($entryKinds as $ek => [$label, $dir, $default]): ?>
                        <label>
                            <input type="radio" name="entry_kind" value="<?= e($ek) ?>" data-money="<?= $default ? '1' : '0' ?>" <?= $ek === $firstKind ? 'checked' : '' ?>>
                            <span><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
                <div class="form-row">
                    <label>Amount
                        <input type="text" name="amount" inputmode="decimal" placeholder="0.00" required autocomplete="off"
                               value="<?= in_array($kind, ['loan', 'card'], true) && $a['installment_cents'] && $firstKind === 'reduce' ? e(money_input((int) $a['installment_cents'])) : '' ?>">
                    </label>
                    <label>Date
                        <input type="date" name="entry_date" value="<?= e(today()) ?>" required>
                    </label>
                </div>
                <label><span>Note <span class="muted">(optional)</span></span>
                    <input type="text" name="note" maxlength="200">
                </label>
                <label class="check-label">
                    <input type="checkbox" name="to_money" value="1" <?= $entryKinds[$firstKind][2] ? 'checked' : '' ?>>
                    <span>Also add to Money <span class="muted">(counts in monthly income / expenses)</span></span>
                </label>
                <button type="submit" class="btn btn-primary">Save entry</button>
                <p class="muted small"><?= e($tips[$kind]) ?></p>
            </form>
        </section>

        <section class="card">
            <h2>History</h2>
            <?php if ($entries): ?>
                <ul class="tx-list">
                    <?php foreach ($entries as $en):
                        $label = $en['note'] === 'Opening amount' ? 'Opening amount' : ($entryKinds[$en['kind']][0] ?? $en['kind']);
                        $sign = in_array($en['kind'], ['add', 'charge'], true) ? '+' : ($en['kind'] === 'reduce' ? '−' : '');
                    ?>
                        <li>
                            <span class="tx-main">
                                <span><?= e($label) ?><?= $en['transaction_id'] ? ' <span class="pill" title="Also recorded in Money">in Money</span>' : '' ?></span>
                                <span class="muted small"><?= e(nice_date($en['entry_date'])) ?><?= $en['note'] && $en['note'] !== 'Opening amount' ? ' · ' . e($en['note']) : '' ?></span>
                            </span>
                            <span class="amount-col">
                                <span class="amount"><?= $sign ?><?= e(money((int) $en['amount_cents'], false)) ?></span>
                                <span class="muted small">bal. <?= e(money((int) $en['running'], false)) ?></span>
                            </span>
                            <form method="post" action="<?= e(url('/account?id=' . (int) $a['id'])) ?>" data-confirm="Delete this entry?<?= $en['transaction_id'] ? ' Its copy in Money will be deleted too.' : '' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_entry">
                                <input type="hidden" name="entry_id" value="<?= (int) $en['id'] ?>">
                                <button type="submit" class="icon-btn danger" aria-label="Delete entry">Delete</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty">No entries yet.</p>
            <?php endif; ?>
        </section>
    </div>

    <section class="card danger-zone">
        <div class="btn-row">
            <form method="post" action="<?= e(url('/account?id=' . (int) $a['id'])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $a['is_closed'] ? 'reopen' : 'close' ?>">
                <button type="submit" class="btn btn-small"><?= $a['is_closed'] ? 'Reopen' : ($kind === 'pawn' ? 'Mark as redeemed' : ($kind === 'investment' ? 'Mark as ended' : 'Mark as settled / closed')) ?></button>
            </form>
            <form method="post" action="<?= e(url('/account?id=' . (int) $a['id'])) ?>" data-confirm="Delete “<?= e($a['name']) ?>” and its whole history? Entries already copied into Money will stay there.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-small danger">Delete</button>
            </form>
        </div>
    </section>
<?php endif; ?>
