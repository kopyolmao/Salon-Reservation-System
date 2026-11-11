<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$role = session('role');
$isCustomer = $role === 'customer';
$greeting = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 18 ? 'Good afternoon' : 'Good evening');
$initials = static function (string $first, string $last): string {
    return strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
};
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
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">OVERVIEW</span>
        <h1><?= esc($greeting) ?>, <?= esc(session('user_name')) ?>.</h1>
        <p><?= $isCustomer ? 'Your appointments and payments at a glance.' : "Here's what's happening at LUMÉ today." ?></p>
    </div>
    <a class="primary-btn" href="<?= site_url($isCustomer ? 'book' : 'appointments') ?>">
        <?= $isCustomer ? '+ New Booking' : 'View Appointments' ?>
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">◷</div>
        <div><span><?= $isCustomer ? 'My Appointments Today' : "Today's Appointments" ?></span><strong><?= esc($todayCount) ?></strong></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">✓</div>
        <div><span>Confirmed</span><strong><?= esc($confirmed) ?></strong></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon gold">₱</div>
        <div><span>Deposits Paid</span><strong>₱<?= esc(number_format($deposits, 2)) ?></strong></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">!</div>
        <div><span>Pending Payment</span><strong><?= esc($pending) ?></strong></div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="hero-card">
        <div class="hero-content">
            <span class="eyebrow">LUMÉ BEAUTY STUDIO</span>
            <h2>Every detail,<br><em>in place.</em></h2>
            <p>Reservations, clients, staff and deposits in one workspace built on real salon data.</p>
            <a class="light-btn" href="<?= site_url($isCustomer ? 'book' : 'appointments') ?>">
                <?= $isCustomer ? 'Book an appointment' : 'Open appointments' ?> →
            </a>
        </div>
        <div class="hero-decoration" style="display: none;">✦</div>
    </div>

    <div class="reservation-policy">
        <div class="section-title">
            <span class="eyebrow">RESERVATION POLICY</span>
            <h3>Payment & Attendance</h3>
        </div>

        <div class="policy-row">
            <div class="policy-number">01</div>
            <div><strong>Required Deposit</strong><p>20% of the service price</p></div>
            <b>20%</b>
        </div>
        <div class="policy-row">
            <div class="policy-number">02</div>
            <div><strong>Cancellation</strong><p>Refund only before the appointment date</p></div>
            <b>Before</b>
        </div>
        <div class="policy-row">
            <div class"policy-number">03</div>
            <div><strong>Payment Hold</strong><p>Unpaid slots expire after 15 minutes</p></div>
            <b>15 min</b>
        </div>

        <div class="payment-powered">
            <span>ONLINE PAYMENT</span>
            <strong>PayMongo</strong>
            <small>TEST MODE - not yet integrated</small>
        </div>
    </div>
</div>

<div class="content-grid">
    <div class="panel">
        <div class="panel-header">
            <div><span class="eyebrow">TODAY</span><h3>Today's Schedule</h3></div>
            <a class="text-btn" href="<?= site_url('appointments') ?>">View all →</a>
        </div>

        <?php if (empty($schedule)): ?>
            <div class="empty-state">No appointments scheduled today.</div>
        <?php else: ?>
            <?php foreach ($schedule as $item): ?>
                <div class="schedule-item">
                    <div class="schedule-time"><?= esc(substr($item['start_time'], 0, 5)) ?></div>
                    <div class="client-avatar"><?= esc($initials($item['customer_first'], $item['customer_last'])) ?></div>
                    <div class="schedule-info">
                        <strong><?= esc($item['customer_first'] . ' ' . $item['customer_last']) ?></strong>
                        <span><?= esc($item['service_name']) ?> with <?= esc($item['stylist_first'] . ' ' . $item['stylist_last']) ?></span>
                    </div>
                    <span class="status <?= esc($statusClass[$item['status']] ?? 'cancelled') ?>"><?= esc($statusLabel[$item['status']] ?? $item['status']) ?></span>
                </div>
            <?php endforeach ?>
        <?php endif ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div><span class="eyebrow">POPULAR</span><h3>Top Services</h3></div>
        </div>

        <?php if (empty($topServices)): ?>
            <div class="empty-state">No bookings yet.</div>
        <?php else: ?>
            <?php foreach ($topServices as $index => $service): ?>
                <div class="service-row">
                    <div class="service-number"><?= esc(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></div>
                    <div class="service-row-info">
                        <strong><?= esc($service['name']) ?></strong>
                        <span><?= esc($service['bookings']) ?> booking(s)</span>
                    </div>
                    <div class="service-price">₱<?= esc(number_format((float) $service['price'], 2)) ?></div>
                </div>
            <?php endforeach ?>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
