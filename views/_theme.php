<?php /** Light / dark switch. Needs $return. */ ?>
<form method="post" action="<?= e(url('/settings')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="theme">
    <input type="hidden" name="return" value="<?= e($return) ?>">
    <div class="seg" role="group" aria-label="Light or dark">
        <?php foreach (['auto' => ['Auto', 'auto'], 'light' => ['Light', 'sun'], 'dark' => ['Dark', 'moon']] as $key => [$label, $ic]): ?>
            <button type="submit" name="theme" value="<?= $key ?>" aria-pressed="<?= theme() === $key ? 'true' : 'false' ?>"><?= icon($ic) ?><?= $label ?></button>
        <?php endforeach; ?>
    </div>
</form>
