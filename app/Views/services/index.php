<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">CATALOG</span>
        <h1>Services</h1>
        <p>The salon's active service catalog.</p>
    </div>
    <?php if (session('role') === 'customer'): ?>
        <a class="primary-btn" href="/book">+ New Booking</a>
    <?php endif ?>
</div>

<?php if ($services === []): ?>
    <div class="panel"><div class="empty-state">No active services yet. Run the seeder to add demo services.</div></div>
<?php else: ?>
    <div class="services-grid">
        <?php foreach ($services as $service): ?>
            <div class="service-card">
                <div class="service-card-icon">✦</div>
                <h3><?= esc($service['name']) ?></h3>
                <p><?= esc($service['description'] ?: 'Salon service.') ?></p>
                <div class="service-card-bottom">
                    <strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong>
                    <span><?= esc($service['duration_minutes']) ?> min</span>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
