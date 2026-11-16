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

<form id="availabilityForm" class="panel date-bar" method="get" action="<?= site_url('book/' . $service['id']) ?>">
    <div class="form-group">
        <label for="date">Appointment date</label>
        <input type="date" id="date" name="date" value="<?= esc($date) ?>" min="<?= esc(date('Y-m-d')) ?>" required>
    </div>
    <div class="form-group">
        <label for="time">Start time</label>
        <input type="time" id="time" name="time" value="<?= esc($time) ?>" required>
    </div>
    <button class="secondary-btn" type="submit">Check availability</button>
</form>

<form id="bookingForm" method="post" action="<?= site_url('book') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
    <input type="hidden" name="appointment_date" value="<?= esc($date) ?>">
    <input type="hidden" name="time" value="<?= esc($time) ?>">

    <div class="booking-layout">
        <section class="panel">
            <?php if ($time === ''): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= icon('clock') ?></span>
                    <strong>Choose a start time</strong>
                    <p>Any minute works. A free stylist is assigned for the full <?= esc($service['duration_minutes']) ?> minutes.</p>
                </div>
            <?php elseif ($stylists === []): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= icon('calendar') ?></span>
                    <strong>No stylist free at <?= esc($time) ?></strong>
                    <p>Every qualified stylist is booked or off at that time.</p>
                    <?php if ($next): ?>
                        <p><a class="text-btn" href="<?= site_url('book/' . $service['id'] . '?date=' . urlencode($date) . '&time=' . urlencode($next)) ?>">Next free start: <?= esc($next) ?></a></p>
                    <?php else: ?>
                        <p>No room left on this date. Try another day.</p>
                    <?php endif ?>
                </div>
            <?php else: ?>
                <div class="panel-header">
                    <div>
                        <span class="eyebrow">AVAILABLE</span>
                        <h3><?= esc($time) ?> on <?= esc(date('l, F j, Y', strtotime($date))) ?></h3>
                    </div>
                </div>

                <p class="row-muted">
                    <?= esc(implode(', ', array_column($stylists, 'stylist_name'))) ?>
                    <?= count($stylists) === 1 ? 'is' : 'are' ?> free.
                    <?= count($stylists) === 1 ? 'This stylist is' : 'The first stylist is' ?> assigned automatically.
                </p>

                <p class="muted-note">Service runs until <?= esc(date('H:i', strtotime($date . ' ' . $time) + (int) $service['duration_minutes'] * 60)) ?> · times are studio time (Asia/Manila).</p>
            <?php endif ?>
        </section>

        <aside class="panel booking-summary">
            <span class="eyebrow">SUMMARY</span>
            <h3><?= esc($service['name']) ?></h3>
            <p class="row-muted"><?= esc(date('l, F j, Y', strtotime($date))) ?><?= $time === '' ? '' : ' · ' . esc($time) ?></p>

            <div class="summary-rows">
                <div><span>Service price</span><strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong></div>
                <div><span>Required deposit (20%)</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.2, 2)) ?></strong></div>
                <div><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.8, 2)) ?></strong></div>
            </div>

            <?php if ($time !== '' && $stylists !== []): ?>
                <button class="primary-btn full-btn" type="submit">
                    Reserve <?= esc($time) ?>
                    <?= icon('arrow-right') ?>
                </button>
                <p class="summary-note"><?= icon('lock') ?> Your slot is held for 15 minutes while the deposit is completed.</p>
            <?php else: ?>
                <p class="summary-note"><?= icon('clock') ?> Pick a date and time above to see availability.</p>
            <?php endif ?>
        </aside>
    </div>
</form>
<?= $this->endSection() ?>
