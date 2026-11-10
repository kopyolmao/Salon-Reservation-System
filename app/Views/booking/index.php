<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING</span>
        <h1>Book an appointment</h1>
        <p>Choose a service to see available dates and stylists.</p>
    </div>
</div>

<?php if ($services === []): ?>
    <div class="panel"><div class="empty-state">No services are available for booking right now.</div></div>
<?php else: ?>
    <div class="services-grid">
        <?php foreach ($services as $service): ?>
            <div class="service-card">
                <div class="service-card-image">
                    <strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong>
                    <span><?= esc($service['duration_minutes']) ?> min</span>
                </div>
                <h3><?= esc($service['name']) ?></h3>
                <p><?= esc($service['description'] ?: 'Salon service.') ?></p>
                <div class="service-card-bottom">
                    <a class="primary-btn" href="<?= site_url('book/' . $service['id']) ?>">Choose date</a>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<div class="panel" style="margin-top: 28px;">
    <div class="panel-header">
        <div><span class="eyebrow">MY BOOKINGS</span><h3>Your reservations</h3></div>
        <a class="text-btn" href="<?= site_url('appointments') ?>">View all ?</a>
    </div>
    <p class="row-muted">Track status, payment and upcoming visits on the appointments page.</p>
</div>
<?= $this->endSection() ?>
