<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING · STEP 1 OF 3</span>
        <h1>Book an appointment</h1>
        <p>Choose a service to see available dates and stylists.</p>
    </div>
</div>

<ol class="flow-steps" aria-label="Booking progress">
    <li class="flow-step is-active"><span>1</span> Service</li>
    <li class="flow-step"><span>2</span> Date &amp; time</li>
    <li class="flow-step"><span>3</span> Confirm</li>
</ol>

<?php if ($services === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= icon('scissors') ?></span>
            <strong>No services available</strong>
            <p>Booking is closed until the catalog has an active service.</p>
        </div>
    </div>
<?php else: ?>
    <div class="services-grid">
        <?php foreach ($services as $service): ?>
            <article class="service-card service-card-select">
                <div class="service-card-image">
                    <span class="service-monogram" aria-hidden="true"><?= esc(strtoupper(substr($service['name'], 0, 1))) ?></span>
                    <span class="service-duration"><?= icon('clock') ?> <?= esc($service['duration_minutes']) ?> min</span>
                </div>
                <div class="service-card-info">
                    <h3><?= esc($service['name']) ?></h3>
                    <p><?= esc($service['description'] ?: 'A considered salon treatment.') ?></p>
                </div>
                <div class="service-card-bottom">
                    <span class="service-price">₱<?= esc(number_format((float) $service['price'], 2)) ?></span>
                    <a class="primary-btn" href="<?= site_url('book/' . $service['id']) ?>">
                        Choose date
                        <?= icon('arrow-right') ?>
                    </a>
                </div>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>

<section class="panel booking-note">
    <div>
        <span class="eyebrow">GOOD TO KNOW</span>
        <h3>A 20% deposit confirms your slot</h3>
        <p>Your chosen time is held for 15 minutes while the deposit is completed. Once PayMongo verifies the payment, the appointment is confirmed and the deadline no longer applies.</p>
    </div>
    <a class="text-btn" href="<?= site_url('appointments') ?>">My bookings <?= icon('arrow-right') ?></a>
</section>
<?= $this->endSection() ?>
