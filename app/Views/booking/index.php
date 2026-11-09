<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1 class="h3">Book an appointment</h1>
<p class="text-muted">Choose a service to see available dates and stylists.</p>

<?php if ($services === []): ?>
    <div class="alert alert-info">No services are available for booking right now.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($services as $service): ?>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h5"><?= esc($service['name']) ?></h2>
                        <?php if ($service['description']): ?>
                            <p class="text-muted mb-2"><?= esc($service['description']) ?></p>
                        <?php endif ?>
                        <p class="mb-3">
                            <span class="badge bg-secondary"><?= esc($service['duration_minutes']) ?> minutes</span>
                            <span class="badge bg-dark">PHP <?= esc(number_format((float) $service['price'], 2)) ?></span>
                        </p>
                        <a class="btn btn-dark" href="/book/<?= esc($service['id'], 'url') ?>">Choose a date</a>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
