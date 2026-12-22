<?php
$cents = fn(string $col) => $editing && (int) $editing[$col] ? money_input((int) $editing[$col]) : '';
$plain = fn(string $col) => $editing ? (string) $editing[$col] : '';
$defaultDate = $month === date('Y-m') ? today() : $month . '-01';
$platform = $editing ? $editing['platform'] : $lastPlatform;
$inMoney = $editing ? ($editing['income_tx_id'] || $editing['cost_tx_id']) : true;
$here = url('/rides?month=' . $month);
?>
<div class="page-head">
    <h1>Rides</h1>
    <nav class="month-nav" aria-label="Month">
        <a class="btn btn-small" href="<?= e(url('/rides?month=' . shift_month($month, -1))) ?>" aria-label="Previous month">‹</a>
        <strong><?= e(month_label($month)) ?></strong>
        <a class="btn btn-small" href="<?= e(url('/rides?month=' . shift_month($month, 1))) ?>" aria-label="Next month">›</a>
    </nav>
</div>

<section class="stats">
    <div class="stat">
        <span class="stat-label">Real profit</span>
        <span class="stat-value <?= $sum['profit'] >= 0 ? 'pos' : 'neg' ?>"><?= e(money($sum['profit'])) ?></span>
        <span class="stat-sub">earnings − fuel − costs</span>
    </div>
    <div class="stat">
        <span class="stat-label">Earned</span>
        <span class="stat-value"><?= e(money($sum['net'])) ?></span>
        <span class="stat-sub">after commission<?= $sum['trips'] ? ' · ' . (int) $sum['trips'] . ' trips' : '' ?></span>
    </div>
    <div class="stat">
        <span class="stat-label">Fuel &amp; costs</span>
        <span class="stat-value neg"><?= e(money($sum['cost'])) ?></span>
    </div>
    <div class="stat">
        <span class="stat-label">Profit per hour</span>
        <span class="stat-value"><?= $sum['hours'] > 0 ? e(money((int) round($sum['hour_profit'] / $sum['hours']))) : '–' ?></span>
        <span class="stat-sub"><?= $sum['km'] > 0 ? e(money((int) round($sum['km_profit'] / $sum['km']))) . ' per km' : 'add hours and km to see this' ?></span>
    </div>
</section>

<div class="grid-2 money-layout">
    <section class="card" id="ride-form">
        <h2><?= $editing ? 'Edit ride day' : 'Add a day of rides' ?></h2>
        <form method="post" action="<?= e($here) ?>" class="stack-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
            <input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
            <fieldset class="seg">
                <legend class="sr-only">App</legend>
                <?php foreach (RIDE_PLATFORMS as $p): ?>
                    <label><input type="radio" name="platform" value="<?= e($p) ?>" <?= $p === $platform ? 'checked' : '' ?>><span><?= e($p) ?></span></label>
                <?php endforeach; ?>
            </fieldset>
            <div class="form-row">
                <label>Date <input type="date" name="ride_date" value="<?= e($editing ? $editing['ride_date'] : $defaultDate) ?>" required></label>
                <label>Earned (fares + tips) <input type="text" name="fares" inputmode="decimal" value="<?= e($cents('fares_cents')) ?>" placeholder="0.00" required autocomplete="off"></label>
            </div>
            <div class="form-row">
                <label>Fuel used <input type="text" name="fuel" inputmode="decimal" value="<?= e($cents('fuel_cents')) ?>" placeholder="0.00" autocomplete="off"></label>
                <label>App commission <input type="text" name="commission" inputmode="decimal" value="<?= e($cents('commission_cents')) ?>" placeholder="0.00" autocomplete="off"></label>
            </div>
            <div class="form-row">
                <label>Other costs <input type="text" name="other" inputmode="decimal" value="<?= e($cents('other_cents')) ?>" placeholder="parking, tolls, wash" autocomplete="off"></label>
                <label>Trips <input type="text" name="trips" inputmode="numeric" value="<?= e($plain('trips')) ?>" autocomplete="off"></label>
            </div>
            <div class="form-row">
                <label>Km driven <input type="text" name="km" inputmode="decimal" value="<?= e($plain('km')) ?>" autocomplete="off"></label>
                <label>Hours <input type="text" name="hours" inputmode="decimal" value="<?= e($plain('hours')) ?>" autocomplete="off"></label>
            </div>
            <label><span>Note <span class="muted">(optional)</span></span>
                <input type="text" name="note" value="<?= e($plain('note')) ?>" maxlength="200">
            </label>
            <label class="check-label">
                <input type="checkbox" name="to_money" value="1" <?= $inMoney ? 'checked' : '' ?>>
                <span>Also add to Money <span class="muted">(earnings as income, fuel and costs as expenses)</span></span>
            </label>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Save rides' ?></button>
                <?php if ($editing): ?><a class="btn" href="<?= e($here) ?>">Cancel</a><?php endif; ?>
            </div>
            <p class="muted small">If the amount you enter already has commission taken off, leave App commission empty. Don't add the same fuel again in Money.</p>
        </form>
    </section>

    <section class="card">
        <h2>Ride days</h2>
        <?php if (count($byPlatform) > 1): ?>
            <?php foreach ($byPlatform as $name => $profit): ?>
                <div class="platforms"><span class="muted"><?= e($name) ?> profit</span><strong><?= e(money($profit)) ?></strong></div>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($rides): ?>
            <ul class="tx-list">
                <?php foreach ($rides as $r):
                    $bits = [];
                    if ($r['trips']) $bits[] = (int) $r['trips'] . ' trips';
                    if ($r['km']) $bits[] = (float) $r['km'] . ' km';
                    if ($r['hours']) $bits[] = (float) $r['hours'] . ' h';
                    if ($r['note']) $bits[] = $r['note'];
                ?>
                    <li>
                        <span class="tx-main">
                            <span><?= e(nice_date($r['ride_date'])) ?> · <?= e($r['platform']) ?></span>
                            <?php if ($bits): ?><span class="muted small"><?= e(implode(' · ', $bits)) ?></span><?php endif; ?>
                        </span>
                        <span class="amount-col">
                            <span class="amount <?= (int) $r['profit_cents'] >= 0 ? 'pos' : 'neg' ?>"><?= e(money((int) $r['profit_cents'], false)) ?></span>
                            <span class="muted small">of <?= e(money((int) $r['net_cents'], false)) ?></span>
                        </span>
                        <span class="row-actions">
                            <a class="icon-btn" href="<?= e(url('/rides?month=' . $month . '&edit=' . (int) $r['id'])) ?>#ride-form">Edit</a>
                            <form method="post" action="<?= e($here) ?>" data-confirm="Delete this ride day? Its copies in Money will be deleted too.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="icon-btn danger">Delete</button>
                            </form>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="empty">No rides recorded for <?= e(month_label($month)) ?>.</p>
        <?php endif; ?>
    </section>
</div>
