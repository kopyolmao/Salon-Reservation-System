<?php
$groups = ['Morning' => [], 'Afternoon' => [], 'Evening' => []];

foreach ($times as $option) {
    $hour = (int) substr($option['time'], 0, 2);
    $period = $hour < 12 ? 'Morning' : ($hour < 17 ? 'Afternoon' : 'Evening');
    $groups[$period][] = $option;
}
?>
<div class="picker-head">
    <div>
        <span class="eyebrow">START TIME</span>
        <h3><?= esc(date('l, F j', strtotime($date))) ?></h3>
    </div>
</div>

<?php if ($times === []): ?>
    <p class="muted-note">No stylist is rostered for this service on this date. Choose another day.</p>
<?php elseif (! $hasOpenTimes): ?>
    <p class="muted-note">No open times left on this date. Choose another day.</p>
<?php else: ?>
    <div class="time-groups">
        <?php foreach ($groups as $groupLabel => $groupTimes): ?>
            <?php if ($groupTimes === []) {
                continue;
            } ?>
            <fieldset class="time-group">
                <legend><?= esc($groupLabel) ?></legend>
                <div class="time-grid">
                    <?php foreach ($groupTimes as $option): ?>
                        <label class="time-chip<?= $option['available'] ? '' : ' is-disabled' ?>">
                            <input type="radio" name="time" value="<?= esc($option['time'], 'attr') ?>" data-label="<?= esc($option['label'], 'attr') ?>" data-end="<?= esc(date('g:i A', strtotime($date . ' ' . $option['time']) + (int) $service['duration_minutes'] * 60), 'attr') ?>"<?= $option['available'] ? ' required' : ' disabled' ?><?= $option['time'] === $time ? ' checked' : '' ?>>
                            <span><?= esc($option['label']) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
            </fieldset>
        <?php endforeach ?>
    </div>
    <p class="muted-note">Greyed times are taken, past, or too short for the <?= esc($service['duration_minutes']) ?>-minute service. Times are studio time (Asia/Manila).</p>
<?php endif ?>
