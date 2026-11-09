<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING</span>
        <h1><?= esc($service['name']) ?></h1>
        <p><?= esc($service['duration_minutes']) ?> minutes · ₱<?= esc(number_format((float) $service['price'], 2)) ?> · 20% deposit</p>
    </div>
    <a class="secondary-btn" href="/book">&larr; All services</a>
</div>

<div class="panel" style="margin-bottom:18px;">
    <form method="get" action="/book/<?= esc($service['id'], 'url') ?>" class="form-inline">
        <div class="form-group" style="margin:0;min-width:220px;">
            <label for="date">Appointment date</label>
            <input type="date" id="date" name="date" value="<?= esc($date) ?>" min="<?= esc(date('Y-m-d')) ?>" required>
        </div>
        <button class="primary-btn" type="submit" style="margin-top:18px;">Show slots</button>
    </form>
</div>

<?php if ($slots === []): ?>
    <div class="panel"><div class="empty-state">No slots are available on this date. Try another date.</div></div>
<?php else: ?>
    <form method="post" action="/book">
        <?= csrf_field() ?>
        <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
        <input type="hidden" name="appointment_date" value="<?= esc($date) ?>">

        <div class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">AVAILABLE</span>
                    <h3><?= esc(count($slots)) ?> slot(s) on <?= esc(date('l, F j, Y', strtotime($date))) ?></h3>
                </div>
            </div>

            <div class="slot-grid">
                <?php foreach ($slots as $slot): ?>
                    <?php $value = $slot['stylist_id'] . '|' . $slot['start_time']; ?>
                    <label class="slot-option">
                        <input type="radio" name="slot" value="<?= esc($value) ?>" <?= old('slot') === $value ? 'checked' : '' ?> required>
                        <span>
                            <?= esc($slot['start_time']) ?> – <?= esc($slot['end_time']) ?>
                            <small><?= esc($slot['stylist_name']) ?></small>
                        </span>
                    </label>
                <?php endforeach ?>
            </div>

            <div class="price-summary">
                <div><span>Service Price</span><strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong></div>
                <div><span>Required Deposit (20%)</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.2, 2)) ?></strong></div>
                <div class="remaining"><span>Remaining Balance</span><strong>₱<?= esc(number_format((float) $service['price'] * 0.8, 2)) ?></strong></div>
            </div>

            <div class="modal-actions">
                <button class="primary-btn" type="submit">Reserve this slot →</button>
            </div>
        </div>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
