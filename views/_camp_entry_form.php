<?php /** Payment / cost form. Needs $formKind, $formAction (path), optional $amount. */ ?>
<form method="post" action="<?= e(url($formAction)) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_entry">
    <input type="hidden" name="kind" value="<?= e($formKind) ?>">
    <label>Amount <input type="text" class="amount" name="amount" inputmode="decimal" value="<?= e($amount ?? '') ?>" placeholder="0" required autocomplete="off" autofocus></label>
    <div class="chips" role="radiogroup" aria-label="For">
        <?php foreach ($formKind === 'payment' ? CAMP_PAYMENTS : CAMP_COSTS as $n => $label): ?>
            <label><input type="radio" name="label" value="<?= e($label) ?>" <?= $label === ($defaultLabel ?? '') || (empty($defaultLabel) && !$n) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
    </div>
    <div class="two">
        <label>Date <input type="date" name="entry_date" value="<?= e(today()) ?>" required></label>
        <label>Note <input type="text" name="note" maxlength="200" placeholder="Optional"></label>
    </div>
    <label class="check"><input type="checkbox" name="to_money" value="1" checked><span>Also add to Money</span></label>
    <button type="submit" class="btn btn-primary">Save</button>
</form>
