<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="auth-wrap">
    <div class="auth-card" style="width:min(560px,100%);">
        <div class="success-icon" style="margin-left:0;">✓</div>
        <span class="eyebrow">BOOKING RECEIVED</span>
        <h1>Reservation pending payment</h1>
        <p class="success-text" style="text-align:left;margin-left:0;">Your slot is held for 15 minutes. Keep this reference number.</p>

        <div class="receipt">
            <div class="receipt-row"><span>Booking ID</span><strong><?= esc($appointment['reference_number']) ?></strong></div>
            <div class="receipt-row"><span>Service</span><strong><?= esc($service['name'] ?? '') ?></strong></div>
            <div class="receipt-row"><span>Stylist</span><strong><?= esc(trim(($stylist['first_name'] ?? '') . ' ' . ($stylist['last_name'] ?? ''))) ?></strong></div>
            <div class="receipt-row"><span>Date</span><strong><?= esc(date('M j, Y', strtotime($appointment['appointment_date']))) ?></strong></div>
            <div class="receipt-row"><span>Time</span><strong><?= esc(substr($appointment['start_time'], 0, 5)) ?> – <?= esc(substr($appointment['end_time'], 0, 5)) ?></strong></div>
            <?php if ($transaction): ?>
                <div class="receipt-row"><span>Total</span><strong>₱<?= esc(number_format((float) $transaction['total_amount'], 2)) ?></strong></div>
                <div class="receipt-row"><span>Deposit due</span><strong>₱<?= esc(number_format((float) $transaction['deposit_amount'], 2)) ?></strong></div>
                <div class="receipt-row total"><span>Remaining balance</span><strong>₱<?= esc(number_format((float) $transaction['remaining_balance'], 2)) ?></strong></div>
            <?php endif ?>
        </div>

        <p class="auth-link" style="text-align:left;">Online payment is not connected yet. The appointment stays <strong>pending payment</strong> until PayMongo is implemented.</p>
        <a class="primary-btn full-btn" href="/appointments">View my bookings</a>
    </div>
</div>
<?= $this->endSection() ?>
