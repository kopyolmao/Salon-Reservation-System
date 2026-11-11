<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$paymentStatus = $appointment['payment_status'] ?? 'unpaid';
$paid = in_array($paymentStatus, ['deposit_paid', 'fully_paid'], true);
$refundPending = $paymentStatus === 'refund_pending';
$expired = $appointment['status'] === 'expired';
$cancelled = $appointment['status'] === 'cancelled';
$pending = $appointment['status'] === 'pending_payment' && ! $paid;
$deadline = $appointment['payment_expires_at'] ?? null;
$statusLabel = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'expired' => 'Expired',
][$appointment['status']] ?? $appointment['status'];
$statusClass = [
    'pending_payment' => 'pending',
    'confirmed' => 'confirmed',
    'in_progress' => 'checked',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
    'expired' => 'expired',
][$appointment['status']] ?? 'cancelled';
$paymentLabel = [
    'unpaid' => 'Unpaid',
    'checkout_pending' => 'Checkout open',
    'deposit_paid' => 'Deposit paid',
    'fully_paid' => 'Fully paid',
    'payment_failed' => 'Payment failed',
    'expired' => 'Expired',
    'refund_pending' => 'Refund pending',
    'partially_refunded' => 'Partially refunded',
    'refunded' => 'Refunded',
][$paymentStatus] ?? $paymentStatus;
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">DEPOSIT PAYMENT</span>
        <h1><?= $paid ? 'Deposit paid' : ($expired ? 'Reservation expired' : ($cancelled ? 'Reservation cancelled' : 'Pay your deposit')) ?></h1>
        <p>Booking <?= esc($appointment['reference_number']) ?></p>
    </div>
    <a class="secondary-btn" href="<?= site_url('appointments') ?>">&larr; My Bookings</a>
</div>

<?php if ($paid): ?>
    <div class="notice info">Your deposit has been received. Your appointment is confirmed.</div>
<?php elseif ($refundPending): ?>
    <div class="notice">Your payment was received after this reservation was released. The slot is not confirmed. The salon will contact you to arrange a refund or a new time.</div>
<?php elseif ($expired): ?>
    <div class="notice">This reservation expired because the deposit was not received before the payment deadline. The slot has been released. Book a new appointment to reserve another time.</div>
<?php elseif ($cancelled): ?>
    <div class="notice">This reservation is no longer active, so it cannot be paid. Book a new appointment to reserve another slot.</div>
<?php elseif (! $paymongoReady): ?>
    <div class="notice">
        Online card and e-wallet payment is not available yet.
        <?php if ($deadline): ?>Your slot is held until <strong><?= esc(date('g:i A', strtotime($deadline))) ?></strong>, after which the reservation expires.<?php endif ?>
        Contact the salon to pay the deposit and confirm your booking.
    </div>
<?php elseif ($pending): ?>
    <div class="notice info">
        <?php if ($deadline): ?>
            Your slot is held until <strong><?= esc(date('g:i A', strtotime($deadline))) ?></strong>. Pay the deposit before then to confirm.
        <?php else: ?>
            Pay the deposit to confirm this reservation.
        <?php endif ?>
        <?php if ($paymentStatus === 'payment_failed'): ?> Your last attempt did not complete; you can try again.<?php endif ?>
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
            <div class="pay-row"><span>Payment status</span><strong><?= esc($paymentLabel) ?></strong></div>
            <?php if ($pending && $deadline): ?>
                <div class="pay-row"><span>Pay before</span><strong><?= esc(date('M j, g:i A', strtotime($deadline))) ?></strong></div>
            <?php endif ?>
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
            <?php elseif ($expired || $cancelled): ?>
                <a class="primary-btn" href="<?= site_url('book') ?>">Book a new appointment</a>
            <?php endif ?>
        </div>

        <?php if ($paid && $appointment['paid_at']): ?>
            <p class="row-muted" style="margin-top:14px;">Paid on <?= esc(date('M j, Y g:i A', strtotime($appointment['paid_at']))) ?>.</p>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
