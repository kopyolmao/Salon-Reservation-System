<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<div class="page-heading" style="margin-bottom: 24px;">
    <div>
        <span class="eyebrow">CONFIRMATION</span>
        <h1>Reservation received</h1>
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
            <div class="receipt-row"><span>Required deposit (20%)</span><strong>₱<?= esc(number_format((float) $transaction['deposit_amount'], 2)) ?></strong></div>
            <div class="receipt-row remaining"><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $transaction['remaining_balance'], 2)) ?></strong></div>
        <?php endif ?>
    </div>

    <?php $payStatus = $transaction['payment_status'] ?? 'pending_payment'; ?>
    <div class="status-indicator" style="margin-bottom: 20px; padding: 12px; border-radius: 10px; background: #faf8f4; border: 1px solid var(--border);">
        <strong>Status:</strong> <span style="color: var(--auth-ink);"><?= $statusLabel[$payStatus] ?? $payStatus ?></span>
    </div>

    <?php if ($payStatus === 'pending_payment'): ?>
        <p style="color: #7f6e5a; font-size: 10px; margin-bottom: 16px;">Online payment is not yet connected. Your slot is held for 15 minutes. The appointment remains <strong>pending payment</strong> until PayMongo is implemented.</p>
    <?php elseif ($payStatus === 'deposit_paid'): ?>
        <p style="color: #4c7658; font-size: 10px; margin-bottom: 16px;">Deposit has been paid. Your reservation is confirmed.</p>
    <?php elseif ($payStatus === 'fully_paid'): ?>
        <p style="color: #4c7658; font-size: 10px; margin-bottom: 16px;">Full payment has been processed. Your reservation is confirmed.</p>
    <?php endif ?>

    <?php if (! $transaction): ?>
        <p style="color: #a95d59; font-size: 10px; margin-bottom: 16px;">Payment not yet recorded. The reservation stays <strong>pending payment</strong>.</p>
    <?php endif ?>

    <a class="primary-btn full-btn" href="<?= site_url('appointments') ?>" style="width: 100%;">View my bookings</a>
</div>

<?= $this->endSection() ?>