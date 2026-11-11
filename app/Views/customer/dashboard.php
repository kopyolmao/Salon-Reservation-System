<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$greeting = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 18 ? 'Good afternoon' : 'Good evening');
$statusClass = [
    'pending_payment' => 'pending',
    'confirmed' => 'confirmed',
    'in_progress' => 'checked',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
    'expired' => 'expired',
];
$statusLabel = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'expired' => 'Expired',
];
$otherDue = array_values(array_filter($due, static fn (array $row): bool => ! $upcoming || (int) $row['id'] !== (int) $upcoming['id']));
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">MY ACCOUNT</span>
        <h1><?= esc($greeting) ?>, <?= esc(session('user_name')) ?>.</h1>
        <p>Your next visit, payments and recent bookings.</p>
    </div>
    <a class="primary-btn" href="<?= site_url('book') ?>">+ Book Appointment</a>
</div>

<div class="panel" style="margin-bottom: 22px;">
    <div class="panel-header">
        <div><span class="eyebrow">UPCOMING</span><h3>Your next appointment</h3></div>
        <a class="text-btn" href="<?= site_url('appointments') ?>">All bookings →</a>
    </div>

    <?php if (! $upcoming): ?>
        <div class="empty-state">
            <p>You don't have any upcoming appointments.</p>
            <p class="row-muted">Choose a service and a time that suits you.</p>
        </div>
    <?php else: ?>
        <div class="pay-rows">
            <div class="pay-row"><span>Service</span><strong><?= esc($upcoming['service_name']) ?></strong></div>
            <div class="pay-row"><span>Stylist</span><strong><?= esc($upcoming['stylist_first'] . ' ' . $upcoming['stylist_last']) ?></strong></div>
            <div class="pay-row"><span>Date &amp; time</span><strong><?= esc(date('D, M j, Y', strtotime($upcoming['appointment_date']))) ?> · <?= esc(substr($upcoming['start_time'], 0, 5)) ?></strong></div>
            <div class="pay-row"><span>Reservation</span><span class="status <?= esc($statusClass[$upcoming['status']] ?? 'cancelled') ?>"><?= esc($statusLabel[$upcoming['status']] ?? $upcoming['status']) ?></span></div>
            <div class="pay-row"><span>Payment</span><strong><?= in_array($upcoming['payment_status'], ['unpaid', 'checkout_pending', 'payment_failed'], true) ? 'Deposit due ₱' . esc(number_format((float) $upcoming['deposit_amount'], 2)) : 'Deposit paid' ?></strong></div>
        </div>

        <div class="pay-actions">
            <?php if ($upcoming['status'] === 'pending_payment'): ?>
                <a class="primary-btn" href="<?= site_url('payments/' . $upcoming['id']) ?>">Pay Deposit</a>
            <?php endif ?>
            <a class="secondary-btn" href="<?= site_url('payments/' . $upcoming['id']) ?>">View Details</a>
        </div>
    <?php endif ?>
</div>

<?php if ($otherDue !== []): ?>
<div class="panel" style="margin-bottom: 22px;">
    <div class="panel-header">
        <div><span class="eyebrow">PAYMENTS</span><h3>Deposits due</h3></div>
        <strong>₱<?= esc(number_format($dueTotal, 2)) ?></strong>
    </div>

    <?php foreach ($otherDue as $item): ?>
        <div class="schedule-item">
            <div class="schedule-time"><?= esc(substr($item['start_time'], 0, 5)) ?></div>
            <div class="schedule-info">
                <strong><?= esc($item['service_name']) ?></strong>
                <span><?= esc(date('M j, Y', strtotime($item['appointment_date']))) ?> · ₱<?= esc(number_format((float) $item['deposit_amount'], 2)) ?> deposit</span>
            </div>
            <a class="action-btn check" href="<?= site_url('payments/' . $item['id']) ?>">Pay deposit</a>
        </div>
    <?php endforeach ?>
</div>
<?php endif ?>

<div class="panel">
    <div class="panel-header">
        <div><span class="eyebrow">HISTORY</span><h3>Recent bookings</h3></div>
        <a class="text-btn" href="<?= site_url('appointments') ?>">View all →</a>
    </div>

    <?php if ($recent === []): ?>
        <div class="empty-state">Your reservation history will appear here.</div>
    <?php else: ?>
        <?php foreach ($recent as $item): ?>
            <div class="schedule-item">
                <div class="schedule-time"><?= esc(substr($item['start_time'], 0, 5)) ?></div>
                <div class="schedule-info">
                    <strong><?= esc($item['service_name']) ?></strong>
                    <span><?= esc(date('M j, Y', strtotime($item['appointment_date']))) ?> with <?= esc($item['stylist_first'] . ' ' . $item['stylist_last']) ?></span>
                </div>
                <span class="status <?= esc($statusClass[$item['status']] ?? 'cancelled') ?>"><?= esc($statusLabel[$item['status']] ?? $item['status']) ?></span>
                <a class="text-btn" href="<?= site_url('payments/' . $item['id']) ?>">Details</a>
            </div>
        <?php endforeach ?>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
