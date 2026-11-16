<div class="carousel-head">
    <div>
        <span class="eyebrow">START TIME</span>
        <h3><?= esc(date('l, F j', strtotime($date))) ?></h3>
    </div>
    <?php if ($times !== []): ?>
        <div class="carousel-actions">
            <button class="carousel-arrow" type="button" data-carousel="timeTrack" data-dir="prev" aria-label="Earlier times"><?= icon('chevron-left') ?></button>
            <button class="carousel-arrow" type="button" data-carousel="timeTrack" data-dir="next" aria-label="Later times"><?= icon('chevron-right') ?></button>
        </div>
    <?php endif ?>
</div>

<?php if ($times === []): ?>
    <p class="muted-note">No stylist is rostered for this service on this date. Choose another day.</p>
<?php elseif (! $hasOpenTimes): ?>
    <p class="muted-note">No open times left on this date. Choose another day.</p>
<?php else: ?>
    <div class="carousel" id="timeTrack" role="radiogroup" aria-label="Start time">
        <?php foreach ($times as $option): ?>
            <label class="time-chip<?= $option['available'] ? '' : ' is-disabled' ?>">
                <input type="radio" name="time" value="<?= esc($option['time'], 'attr') ?>" data-label="<?= esc($option['label'], 'attr') ?>" data-end="<?= esc(date('g:i A', strtotime($date . ' ' . $option['time']) + (int) $service['duration_minutes'] * 60), 'attr') ?>"<?= $option['available'] ? ' required' : ' disabled' ?><?= $option['time'] === $time ? ' checked' : '' ?>>
                <span><?= esc($option['label']) ?></span>
            </label>
        <?php endforeach ?>
    </div>
    <p class="muted-note">Greyed times are taken, past, or too short for the <?= esc($service['duration_minutes']) ?>-minute service. Times are studio time (Asia/Manila).</p>
<?php endif ?>
