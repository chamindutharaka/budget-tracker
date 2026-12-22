<?php /** Goal fields. Needs $g (row or null). */ ?>
<label>Saving for <input type="text" name="name" value="<?= $g ? e($g['name']) : '' ?>" maxlength="80" placeholder="e.g. Emergency money, new tents" required autocomplete="off" <?= $g ? '' : 'autofocus' ?>></label>
<label>Target amount <input type="text" class="amount" name="target" inputmode="decimal" value="<?= $g ? e(money_input((int) $g['target_cents'])) : '' ?>" placeholder="0" required autocomplete="off"></label>
<label><span>By when <span class="muted">(optional)</span></span> <input type="date" name="target_date" value="<?= $g ? e($g['target_date']) : '' ?>"></label>
<button type="submit" class="btn btn-primary">Save</button>
