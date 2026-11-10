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
            <div class="service-card" tabindex="0" role="button" aria-label="View <?= esc($service['name']) ?> service details">
                <div class="service-card-image">
                    <?= $service['image_url'] ? "<img src=\"" . esc($service['image_url']) . "\" alt=\"" . esc($service['name']) . "\" class=\"service-image\" \>" : '' ?>
                </div>
                <div class="service-card-info">
                    <h3><?= esc($service['name']) ?></h3>
                    <p><?= esc($service['description'] ?: 'Salon service.') ?></p>
                </div>
                <div class="service-card-bottom">
                    <div>
                        <strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong>
                        <span><?= esc($service['duration_minutes']) ?> min</span>
                    </div>
                    <a class="primary-btn" href="/book/<?= esc($service['id'], 'url') ?>">Choose date</a>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<style>
.service-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 14px;
  overflow: hidden;
  transition: .2s;
  height: 100%;
}

.service-card:hover,
.service-card:focus-visible {
  border-color: var(--champagne);
  box-shadow: 0 8px 25px rgba(198, 161, 107, 0.15);
}

.service-card:focus {
  outline: 2px solid var(--champagne);
  outline-offset: 2px;
}

.service-card-image {
  position: relative;
  aspect-ratio: 16/12;
  background: var(--gold-light);
  overflow: hidden;
}

.service-card-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform .3s;
}

.service-card-image::after {
  content: '';
  position: absolute;
  inset: 0;
  background: rgba(48, 35, 24, 0.4);
  opacity: 0;
  transition: opacity .2s;
}

.service-card:hover .service-card-image::after,
.service-card:focus .service-card-image::after {
  opacity: 1;
}

.service-card-info {
  padding: 16px 18px 0;
}

.service-card-info h3 {
  font-family: "Playfair Display", serif;
  font-size: 18px;
  margin-bottom: 6px;
}

.service-card-info p {
  color: #968e85;
  font-size: 10px;
  line-height: 1.6;
  margin: 4px 0 14px;
}

.service-card-bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 18px;
  border-top: 1px solid var(--border);
}

@media (max-width: 1100px) {
  .services-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 800px) {
  .services-grid {
    grid-template-columns: 1fr;
  }
}
</style>
<?= $this->endSection() ?>
