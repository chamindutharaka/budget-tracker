<?php
/** Category <select> with Expense / Income groups. Needs $expenseCats, $incomeCats, optional $selected. */
$selected = $selected ?? null;
?>
<select name="category_id" required>
    <optgroup label="Expense">
        <?php foreach ($expenseCats as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $selected === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </optgroup>
    <optgroup label="Income">
        <?php foreach ($incomeCats as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) $selected === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </optgroup>
</select>
