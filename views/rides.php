<?php
$here = '/rides?month=' . $month;
$cents = fn(string $col) => $editing && (int) $editing[$col] ? money_input((int) $editing[$col]) : '';
$plain = fn(string $col) => $editing ? (string) $editing[$col] : '';
$platform = $editing ? $editing['platform'] : $lastPlatform;
$inMoney = $editing ? ($editing['income_tx_id'] || $editing['cost_tx_id']) : true;
$open = $editing || isset($_GET['add']);
$colors = ['PickMe' => '#d99a00', 'Uber' => '#475569', 'Other' => '#0f766e'];
?>
<header class="head">
    <h1>Rides</h1>
    <button type="button" class="round accent" data-sheet="ride-sheet" aria-label="Add a day of rides"><?= icon('plus') ?></button>
</header>
<?= month_nav('/rides', $month) ?>

<section class="sec">
    <div class="hero">
        <p class="label">Profit after fuel and costs</p>
        <p class="big"><?= money_big($sum['profit']) ?></p>
        <p class="sub"><?= e(money($sum['net'], false)) ?> earned, <?= e(money($sum['cost'], false)) ?> costs</p>
    </div>
    <?php if ($sum['hours'] > 0 || $sum['km'] > 0): ?>
        <div class="pair">
            <div class="fig"><span>Per hour</span><strong><?= $sum['hours'] > 0 ? e(money((int) round($sum['hour_profit'] / $sum['hours']), false)) : '–' ?></strong></div>
            <div class="fig"><span>Per km</span><strong><?= $sum['km'] > 0 ? e(money((int) round($sum['km_profit'] / $sum['km']), false)) : '–' ?></strong></div>
        </div>
    <?php endif; ?>
</section>

<?php if (count($byPlatform) > 1): ?>
    <section class="card"><dl class="facts">
        <?php foreach ($byPlatform as $name => $profit): ?><div><dt><?= e($name) ?> profit</dt><dd><?= e(money($profit, false)) ?></dd></div><?php endforeach; ?>
    </dl></section>
<?php endif; ?>

<section class="sec">
    <?php if ($rides): ?>
        <ul class="list">
            <?php foreach ($rides as $r):
                $bits = array_filter([
                    $r['platform'], $r['trips'] ? (int) $r['trips'] . ' trips' : null, $r['km'] ? (float) $r['km'] . ' km' : null,
                    $r['hours'] ? (float) $r['hours'] . ' h' : null, $r['note'],
                ]);
            ?>
                <li><a class="row" href="<?= e(url($here . '&edit=' . (int) $r['id'])) ?>">
                    <?= avatar($r['platform'], $colors[$r['platform']] ?? null) ?>
                    <span class="row-main"><span class="t"><?= e(nice_date($r['ride_date'])) ?></span><span class="s"><?= e(implode(' · ', $bits)) ?></span></span>
                    <span class="amt <?= (int) $r['profit_cents'] < 0 ? 'neg' : '' ?>"><?= e(money((int) $r['profit_cents'], false)) ?></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">No rides in <?= e(month_label($month)) ?>. Add a day to see your real profit after fuel.</p>
    <?php endif; ?>
</section>

<?php sheet_open('ride-sheet', $editing ? 'Edit ride day' : 'Add ride day', $open, $open ? $here : ''); ?>
    <form method="post" action="<?= e(url($here)) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
        <input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
        <div class="seg" role="radiogroup" aria-label="App">
            <?php foreach (RIDE_PLATFORMS as $p): ?>
                <label><input type="radio" name="platform" value="<?= e($p) ?>" <?= $p === $platform ? 'checked' : '' ?>><span><?= e($p) ?></span></label>
            <?php endforeach; ?>
        </div>
        <label>Earned, with tips <input type="text" class="amount" name="fares" inputmode="decimal" value="<?= e($cents('fares_cents')) ?>" placeholder="0" required autocomplete="off" <?= $editing ? '' : 'autofocus' ?>></label>
        <div class="two">
            <label>Fuel used <input type="text" name="fuel" inputmode="decimal" value="<?= e($cents('fuel_cents')) ?>" placeholder="0" autocomplete="off"></label>
            <label>Date <input type="date" name="ride_date" value="<?= e($editing ? $editing['ride_date'] : ($month === date('Y-m') ? today() : $month . '-01')) ?>" required></label>
        </div>
        <details class="extra" <?= $editing ? 'open' : '' ?>>
            <summary>Commission, km, hours and more</summary>
            <div class="form">
                <div class="two">
                    <label>App commission <input type="text" name="commission" inputmode="decimal" value="<?= e($cents('commission_cents')) ?>" placeholder="0" autocomplete="off"></label>
                    <label>Parking, tolls, other <input type="text" name="other" inputmode="decimal" value="<?= e($cents('other_cents')) ?>" placeholder="0" autocomplete="off"></label>
                </div>
                <div class="two">
                    <label>Hours <input type="text" name="hours" inputmode="decimal" value="<?= e($plain('hours')) ?>" autocomplete="off"></label>
                    <label>Km driven <input type="text" name="km" inputmode="decimal" value="<?= e($plain('km')) ?>" autocomplete="off"></label>
                </div>
                <div class="two">
                    <label>Trips <input type="text" name="trips" inputmode="numeric" value="<?= e($plain('trips')) ?>" autocomplete="off"></label>
                    <label>Note <input type="text" name="note" value="<?= e($plain('note')) ?>" maxlength="200"></label>
                </div>
                <p class="hint">Leave commission empty if the app already took it off.</p>
            </div>
        </details>
        <label class="check"><input type="checkbox" name="to_money" value="1" <?= $inMoney ? 'checked' : '' ?>><span>Also add to Money</span></label>
        <button type="submit" class="btn btn-primary">Save</button>
        <?php if ($editing): ?><button type="submit" form="ride-delete" class="btn btn-danger">Delete ride day</button><?php endif; ?>
    </form>
    <?php if ($editing): ?>
        <form method="post" action="<?= e(url($here)) ?>" id="ride-delete" data-confirm="Delete this ride day? Its copies in Money will be deleted too.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        </form>
    <?php endif; ?>
<?php sheet_close(); ?>
