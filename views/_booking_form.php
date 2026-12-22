<?php /** Booking fields. Needs $b (row or null). */ ?>
<label>Customer <input type="text" name="customer" value="<?= $b ? e($b['customer']) : '' ?>" maxlength="80" required autocomplete="off" <?= $b ? '' : 'autofocus' ?>></label>
<div class="two">
    <label>From <input type="date" name="start_date" value="<?= e($b ? $b['start_date'] : today()) ?>" required></label>
    <label>To <input type="date" name="end_date" value="<?= $b ? e($b['end_date']) : '' ?>"></label>
</div>
<div class="two">
    <label>Total price <input type="text" name="price" inputmode="decimal" value="<?= $b ? e(money_input((int) $b['price_cents'])) : '' ?>" placeholder="0" required autocomplete="off"></label>
    <?php if ($b): ?>
        <label>People <input type="text" name="people" inputmode="numeric" value="<?= e($b['people']) ?>" autocomplete="off"></label>
    <?php else: ?>
        <label>Advance paid <input type="text" name="advance" inputmode="decimal" placeholder="0" autocomplete="off"></label>
    <?php endif; ?>
</div>
<label>Trip, place or gear <input type="text" name="package" value="<?= $b ? e($b['package']) : '' ?>" maxlength="120" placeholder="e.g. Riverston, 2 tents"></label>
<div class="two">
    <label>Phone <input type="tel" name="phone" value="<?= $b ? e($b['phone']) : '' ?>" maxlength="20" autocomplete="off"></label>
    <?php if (!$b): ?><label>People <input type="text" name="people" inputmode="numeric" autocomplete="off"></label><?php endif; ?>
</div>
<label>Notes <textarea name="note" rows="2" maxlength="2000"><?= $b ? e($b['note']) : '' ?></textarea></label>
