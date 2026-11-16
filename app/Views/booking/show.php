<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$selectedLabel = $time === '' ? '' : date('g:i A', strtotime($date . ' ' . $time));
$endLabel = $time === '' ? '' : date('g:i A', strtotime($date . ' ' . $time) + (int) $service['duration_minutes'] * 60);
$activeMonth = date('Y-m', strtotime($date));
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING · STEP 2 OF 3</span>
        <h1><?= esc($service['name']) ?></h1>
        <p><?= esc($service['duration_minutes']) ?> minutes · ₱<?= esc(number_format((float) $service['price'], 2)) ?> · 20% deposit</p>
    </div>
    <a class="secondary-btn" href="<?= site_url('book') ?>"><?= icon('arrow-left') ?> All services</a>
</div>

<ol class="flow-steps" aria-label="Booking progress">
    <li class="flow-step is-complete"><span><?= icon('check') ?></span> Service</li>
    <li class="flow-step is-active"><span>2</span> Date &amp; time</li>
    <li class="flow-step"><span>3</span> Confirm</li>
</ol>

<form id="bookingForm" method="post" action="<?= site_url('book') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
    <input type="hidden" name="appointment_date" value="<?= esc($date) ?>">

    <div class="booking-layout">
        <div class="booking-picks">
            <section class="panel">
                <div class="carousel-head">
                    <div>
                        <span class="eyebrow">DATE</span>
                        <h3>Choose a date</h3>
                    </div>
                    <div class="carousel-actions">
                        <button class="carousel-arrow" type="button" data-carousel="dateTrack" data-dir="prev" aria-label="Earlier dates"><?= icon('chevron-left') ?></button>
                        <button class="carousel-arrow" type="button" data-carousel="dateTrack" data-dir="next" aria-label="Later dates"><?= icon('chevron-right') ?></button>
                    </div>
                </div>

                <div class="month-tabs" aria-label="Jump to month">
                    <?php foreach ($months as $key => $label): ?>
                        <button class="month-tab<?= $key === $activeMonth ? ' is-active' : '' ?>" type="button" data-month="<?= esc($key, 'attr') ?>"<?= $key === $activeMonth ? ' aria-current="true"' : '' ?>><?= esc($label) ?></button>
                    <?php endforeach ?>
                </div>

                <div class="carousel" id="dateTrack">
                    <?php foreach ($dates as $day): ?>
                        <?php if ($day['available']): ?>
                            <a class="day-chip<?= $day['date'] === $date ? ' is-selected' : '' ?>" href="<?= site_url('book/' . $service['id'] . '?date=' . $day['date']) ?>" data-month="<?= esc(substr($day['date'], 0, 7), 'attr') ?>" data-times-url="<?= esc(site_url('book/' . $service['id'] . '/times?date=' . $day['date']), 'attr') ?>" data-summary="<?= esc(date('l, F j, Y', strtotime($day['date'])), 'attr') ?>"<?= $day['date'] === $date ? ' aria-current="date"' : '' ?>>
                                <span><?= esc($day['weekday']) ?></span>
                                <strong><?= esc($day['day']) ?></strong>
                                <span><?= esc($day['month']) ?></span>
                            </a>
                        <?php else: ?>
                            <span class="day-chip is-disabled" data-month="<?= esc(substr($day['date'], 0, 7), 'attr') ?>" aria-disabled="true" title="No open times">
                                <span><?= esc($day['weekday']) ?></span>
                                <strong><?= esc($day['day']) ?></strong>
                                <span><?= esc($day['month']) ?></span>
                            </span>
                        <?php endif ?>
                    <?php endforeach ?>
                </div>
            </section>

            <section class="panel" id="timePanel" aria-live="polite">
                <?= $this->include('booking/_time_panel', [
                    'service' => $service,
                    'date' => $date,
                    'time' => $time,
                    'times' => $times,
                    'hasOpenTimes' => $hasOpenTimes,
                ]) ?>
            </section>
        </div>

        <aside class="panel booking-summary">
            <span class="eyebrow">SUMMARY</span>
            <h3><?= esc($service['name']) ?></h3>
            <p class="row-muted" data-summary-date><?= esc(date('l, F j, Y', strtotime($date))) ?></p>
            <p class="row-muted" data-selected-time><?= $time === '' ? 'No time selected' : esc($selectedLabel) ?></p>
            <p class="summary-end" data-ends-at<?= $time === '' ? ' hidden' : '' ?>><?= $time === '' ? '' : 'Ends at ' . esc($endLabel) ?></p>

            <div class="summary-rows">
                <div><span>Service price</span><strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong></div>
                <div><span>Required deposit (20%)</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.2, 2)) ?></strong></div>
                <div><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.8, 2)) ?></strong></div>
            </div>

            <button id="reserveButton" class="primary-btn full-btn" type="submit"<?= $hasOpenTimes ? '' : ' disabled' ?>>
                <span data-reserve-label><?= $time === '' ? 'Reserve appointment' : 'Reserve ' . esc($selectedLabel) ?></span>
                <?= icon('arrow-right') ?>
            </button>
            <p class="summary-note"><?= icon('lock') ?> Your slot is held for 15 minutes while the deposit is completed.</p>
        </aside>
    </div>
</form>
<?= $this->endSection() ?>
