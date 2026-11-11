<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$paymentStatus = $transaction['payment_status'] ?? 'unpaid';
$paid = in_array($paymentStatus, ['deposit_paid', 'fully_paid'], true);
$expired = $appointment['status'] === 'expired';
$statusLabel = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'expired' => 'Expired',
][$appointment['status']] ?? $appointment['status'];
?>
<div class="page-heading" style="margin-bottom: 24px;">
    <div>
        <span class="eyebrow">CONFIRMATION</span>
        <h1><?= $paid ? 'Appointment confirmed' : 'Reservation received' ?></h1>
        <p>Booking <?= esc($appointment['reference_number']) ?></p>
    </div>
</div>

<div class="panel form-panel" style="max-width: 600px; margin: 0 auto;">
    <div class="receipt" style="background: white; border: 1px solid var(--border); border-radius: 15px; padding: 24px; margin-bottom: 24px;">
        <div class="receipt-row"><span>Booking ID</span><strong><?= esc($appointment['reference_number']) ?></strong></div>
        <div class="receipt-row"><span>Service</span><strong><?= esc($service['name'] ?? '') ?></strong></div>
        <div class="receipt-row"><span>Stylist</span><strong><?= esc(trim(($stylist['first_name'] ?? '') . ' ' . ($stylist['last_name'] ?? ''))) ?></strong></div>
        <div class="receipt-row"><span>Date</span><strong><?= esc(date('M j, Y', strtotime($appointment['appointment_date']))) ?></strong></div>
        <div class="receipt-row"><span>Time</span><strong><?= esc(substr($appointment['start_time'], 0, 5)) ?> – <?= esc(substr($appointment['end_time'], 0, 5)) ?></strong></div>
        <?php if ($transaction): ?>
            <div class="receipt-row total"><span>Total</span><strong>₱<?= esc(number_format((float) $transaction['total_amount'], 2)) ?></strong></div>
            <div class="receipt-row"><span>Required deposit (<?= esc((float) $transaction['deposit_percentage']) ?>%)</span><strong>₱<?= esc(number_format((float) $transaction['deposit_amount'], 2)) ?></strong></div>
            <div class="receipt-row remaining"><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $transaction['remaining_balance'], 2)) ?></strong></div>
        <?php endif ?>
    </div>

    <div class="status-indicator" style="margin-bottom: 20px; padding: 12px; border-radius: 10px; background: #faf8f4; border: 1px solid var(--border);">
        <strong>Status:</strong> <span><?= esc($statusLabel) ?></span>
    </div>

    <?php if ($paid): ?>
        <p style="color: #4c7658; font-size: 10px; margin-bottom: 16px;">Your deposit has been received. Your appointment is confirmed.</p>
    <?php elseif ($expired): ?>
        <p style="color: #a95d59; font-size: 10px; margin-bottom: 16px;">The payment deadline passed, so this reservation expired and the slot was released. Book a new appointment to reserve another time.</p>
    <?php elseif ($appointment['status'] === 'pending_payment'): ?>
        <p style="color: #7f6e5a; font-size: 10px; margin-bottom: 16px;">
            Your reservation is created but not yet confirmed. Pay the deposit before
            <strong><?= esc($appointment['payment_expires_at'] ? date('g:i A', strtotime($appointment['payment_expires_at'])) : 'the payment deadline') ?></strong>
            to keep this slot. If the deposit is not received by then, the reservation expires.
        </p>
    <?php endif ?>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <?php if ($appointment['status'] === 'pending_payment'): ?>
            <a class="primary-btn" href="<?= site_url('payments/' . $appointment['id']) ?>">Pay Deposit</a>
        <?php endif ?>
        <a class="secondary-btn" href="<?= site_url('appointments') ?>">View my bookings</a>
    </div>
</div>

<?= $this->endSection() ?>
