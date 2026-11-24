<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING · STEP 1 OF 3</span>
        <h1>Book an appointment</h1>
        <p>Add one or more services to your visit, then choose a separate date and time for each.</p>
    </div>
</div>

<ol class="flow-steps" aria-label="Booking progress">
    <li class="flow-step is-active"><span>1</span> Services</li>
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
                    <?php $inCart = in_array((int) $service['id'], array_map('intval', array_column($cartServices, 'id')), true); ?>
                    <form method="post" action="<?= site_url($inCart ? 'book/cart/remove' : 'book/cart/add') ?>"
                        data-cart-form data-cart-context="booking"
                        data-add-url="<?= site_url('book/cart/add') ?>"
                        data-remove-url="<?= site_url('book/cart/remove') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
                        <input type="hidden" name="cart_context" value="booking">
                        <button class="primary-btn" type="submit" aria-pressed="<?= $inCart ? 'true' : 'false' ?>">
                            <span data-cart-label><?= $inCart ? 'Remove from visit' : 'Add to visit' ?></span>
                            <span data-cart-indicator aria-hidden="true"><?= $inCart ? '−' : '+' ?></span>
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>

<p data-cart-status hidden role="status" aria-live="polite"></p>
<div data-cart-summary="booking">
    <?= $this->include('booking/_cart_summary', ['cartServices' => $cartServices]) ?>
</div>

<section class="panel booking-note">
    <div>
        <span class="eyebrow">GOOD TO KNOW</span>
        <h3>A 20% deposit confirms your visit</h3>
        <p>Your chosen sessions are held together for 15 minutes while one deposit is completed. Once PayMongo verifies the payment, every appointment in the visit is confirmed.</p>
    </div>
    <a class="text-btn" href="<?= site_url('appointments') ?>">My bookings <?= icon('arrow-right') ?></a>
</section>
<?= $this->endSection() ?>
