<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$paid = in_array($appointment['payment_status'], ['deposit_paid', 'fully_paid'], true);
$cancelled = $appointment['status'] === 'cancelled';
$pending = $appointment['status'] === 'pending_payment' && ! $paid;
$statusLabel = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
][$appointment['status']] ?? $appointment['status'];
$statusClass = [
    'pending_payment' => 'pending',
    'confirmed' => 'confirmed',
    'in_progress' => 'checked',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
][$appointment['status']] ?? 'cancelled';
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">DEPOSIT PAYMENT</span>
        <h1><?= $paid ? 'Deposit paid' : ($cancelled ? 'Reservation cancelled' : 'Pay your deposit') ?></h1>
        <p>Booking <?= esc($appointment['reference_number']) ?></p>
    </div>
    <a class="secondary-btn" href="<?= site_url('appointments') ?>">&larr; My Bookings</a>
</div>

<?php if ($cancelled && ! $paid): ?>
    <div class="notice">This reservation is no longer active, so it cannot be paid. Book a new appointment to reserve another slot.</div>
<?php elseif (! $paid && ! $paymongoReady): ?>
    <div class="notice">
        Online card and e-wallet payment is not available yet. Your slot is held until
        <strong><?= esc($holdExpiresAt) ?></strong>, after which the reservation expires.
        Contact the salon to pay the deposit and confirm your booking.
    </div>
<?php elseif ($pending): ?>
    <div class="notice info">
        Your slot is held until <strong><?= esc($holdExpiresAt) ?></strong>. Pay the deposit before then to confirm.
    </div>
<?php endif ?>

<div class="pay-grid">
    <div class="pay-card">
        <span class="eyebrow">RESERVATION</span>
        <h3 style="margin:8px 0 4px;"><?= esc($appointment['service_name']) ?></h3>
        <p class="row-muted">with <?= esc($appointment['stylist_first'] . ' ' . $appointment['stylist_last']) ?></p>

        <div class="pay-rows">
            <div class="pay-row"><span>Date</span><strong><?= esc(date('l, M j, Y', strtotime($appointment['appointment_date']))) ?></strong></div>
            <div class="pay-row"><span>Time</span><strong><?= esc(substr($appointment['start_time'], 0, 5)) ?> – <?= esc(substr($appointment['end_time'], 0, 5)) ?></strong></div>
            <div class="pay-row"><span>Duration</span><strong><?= esc($appointment['duration_minutes']) ?> min</strong></div>
            <div class="pay-row"><span>Booking status</span><span class="status <?= esc($statusClass) ?>"><?= esc($statusLabel) ?></span></div>
            <div class="pay-row"><span>Payment status</span><strong><?= esc($paid ? 'Deposit paid' : 'Unpaid') ?></strong></div>
        </div>
    </div>

    <div class="pay-card">
        <span class="eyebrow">AMOUNT DUE</span>

        <div class="pay-rows">
            <div class="pay-row"><span>Service total</span><strong>₱<?= esc(number_format((float) $appointment['total_amount'], 2)) ?></strong></div>
            <div class="pay-row"><span>Required deposit (<?= esc((float) $appointment['deposit_percentage']) ?>%)</span><strong>₱<?= esc(number_format((float) $appointment['deposit_amount'], 2)) ?></strong></div>
            <div class="pay-row"><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $appointment['remaining_balance'], 2)) ?></strong></div>
            <div class="pay-row total"><span><?= $paid ? 'Paid' : 'Deposit due now' ?></span><strong>₱<?= esc(number_format((float) $appointment['deposit_amount'], 2)) ?></strong></div>
        </div>

        <div class="pay-actions">
            <?php if ($pending && $paymongoReady): ?>
                <form method="post" action="<?= site_url('payments/' . $appointment['id'] . '/checkout') ?>">
                    <?= csrf_field() ?>
                    <button class="primary-btn" type="submit">Pay Deposit</button>
                </form>
            <?php elseif ($paid): ?>
                <a class="primary-btn" href="<?= site_url('appointments') ?>">View My Bookings</a>
            <?php endif ?>
        </div>

        <?php if ($paid && $appointment['paid_at']): ?>
            <p class="row-muted" style="margin-top:14px;">Paid on <?= esc(date('M j, Y g:i A', strtotime($appointment['paid_at']))) ?>.</p>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
