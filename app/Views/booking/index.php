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
                <div class="service-card-icon">✦</div>
                <h3><?= esc($service['name']) ?></h3>
                <p><?= esc($service['description'] ?: 'Salon service.') ?></p>
                <div class="service-card-bottom">
                    <div>
                        <strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong>
                        <span style="display:block"><?= esc($service['duration_minutes']) ?> min</span>
                    </div>
                    <a class="primary-btn" href="/book/<?= esc($service['id'], 'url') ?>">Choose date</a>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
