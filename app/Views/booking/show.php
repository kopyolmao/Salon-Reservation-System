<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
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

<form class="panel date-bar" method="get" action="<?= site_url('book/' . $service['id']) ?>">
    <div class="form-group">
        <label for="date">Appointment date</label>
        <input type="date" id="date" name="date" value="<?= esc($date) ?>" min="<?= esc(date('Y-m-d')) ?>" required>
    </div>
    <button class="secondary-btn" type="submit">Show available slots</button>
</form>

<?php if ($slots === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= icon('calendar') ?></span>
            <strong>No slots on this date</strong>
            <p>Every stylist is booked or off duty. Try another date.</p>
        </div>
    </div>
<?php else: ?>
    <form id="bookingForm" method="post" action="<?= site_url('book') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
        <input type="hidden" name="appointment_date" value="<?= esc($date) ?>">

        <div class="booking-layout">
            <section class="panel">
                <div class="panel-header">
                    <div>
                        <span class="eyebrow">AVAILABLE</span>
                        <h3><?= esc(count($slots)) ?> slot<?= count($slots) === 1 ? '' : 's' ?> on <?= esc(date('l, F j, Y', strtotime($date))) ?></h3>
                    </div>
                </div>

                <div class="slot-grid">
                    <?php foreach ($slots as $slot): ?>
                        <?php $value = $slot['stylist_id'] . '|' . $slot['start_time']; ?>
                        <label class="slot-option">
                            <input type="radio" name="slot" value="<?= esc($value) ?>" <?= old('slot') === $value ? 'checked' : '' ?> required>
                            <span class="slot-card">
                                <strong><?= esc($slot['start_time']) ?> – <?= esc($slot['end_time']) ?></strong>
                                <small><?= esc($slot['stylist_name']) ?></small>
                            </span>
                        </label>
                    <?php endforeach ?>
                </div>

                <p class="muted-note">Times are shown in studio time (Asia/Manila). Each slot includes the full service duration.</p>
            </section>

            <aside class="panel booking-summary">
                <span class="eyebrow">SUMMARY</span>
                <h3><?= esc($service['name']) ?></h3>
                <p class="row-muted"><?= esc(date('l, F j, Y', strtotime($date))) ?></p>

                <div class="summary-rows">
                    <div><span>Service price</span><strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong></div>
                    <div><span>Required deposit (20%)</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.2, 2)) ?></strong></div>
                    <div><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.8, 2)) ?></strong></div>
                </div>

                <button class="primary-btn full-btn" type="submit">
                    Reserve this slot
                    <?= icon('arrow-right') ?>
                </button>
                <p class="summary-note"><?= icon('lock') ?> Your slot is held for 15 minutes while the deposit is completed.</p>
            </aside>
        </div>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
