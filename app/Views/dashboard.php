<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$role = session('role');
$isCustomer = $role === 'customer';
$greeting = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) session('user_name')))[0] ?: 'there';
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
        <span class="eyebrow">OVERVIEW · <?= esc(date('l, F j')) ?></span>
        <h1><?= esc($greeting) ?>, <?= esc($firstName) ?>.</h1>
        <p>Here is how the studio is running today.</p>
    </div>
    <a class="primary-btn" href="<?= site_url('appointments') ?>">
        View appointments
        <?= icon('arrow-right') ?>
    </a>
</div>

<section class="studio-hero" aria-labelledby="studio-hero-title">
    <div class="studio-hero-copy">
        <span class="eyebrow">LUMÉ BEAUTY STUDIO</span>
        <h2 id="studio-hero-title">Every detail,<br><em>in place.</em></h2>
        <p>Reservations, clients, staff and deposits in one quiet workspace built on real salon data.</p>
        <div class="studio-hero-actions">
            <a class="light-btn" href="<?= site_url('appointments') ?>">
                Open the day
                <?= icon('arrow-right') ?>
            </a>
            <a class="ghost-btn" href="<?= site_url('services') ?>">Service catalog</a>
        </div>
    </div>
    <div class="studio-hero-visual">
        <img src="<?= base_url('assets/img/lume-still-life.jpg') ?>" alt="" width="1400" height="2100" decoding="async">
        <div class="studio-hero-badge">
            <span>Today</span>
            <strong><?= esc($todayCount) ?> appointment<?= (int) $todayCount === 1 ? '' : 's' ?></strong>
        </div>
    </div>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-icon"><?= icon('calendar') ?></span>
        <div><span>Today's appointments</span><strong><?= esc($todayCount) ?></strong></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon green"><?= icon('check') ?></span>
        <div><span>Confirmed today</span><strong><?= esc($confirmed) ?></strong></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon gold"><?= icon('wallet') ?></span>
        <div><span>Deposits collected</span><strong><small>₱</small><?= esc(number_format($deposits, 2)) ?></strong></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon red"><?= icon('clock') ?></span>
        <div><span>Awaiting payment</span><strong><?= esc($pending) ?></strong></div>
    </div>
</div>

<div class="content-grid">
    <section class="panel">
        <div class="panel-header">
            <div>
                <span class="eyebrow">TODAY</span>
                <h3>Studio schedule</h3>
            </div>
            <a class="text-btn" href="<?= site_url('appointments') ?>">View all <?= icon('arrow-right') ?></a>
        </div>

        <?php if (empty($schedule)): ?>
            <div class="empty-state">
                <span class="empty-icon"><?= icon('calendar') ?></span>
                <strong>No appointments today</strong>
                <p>The day is clear. Upcoming reservations will appear here.</p>
            </div>
        <?php else: ?>
            <ol class="timeline">
                <?php foreach ($schedule as $item): ?>
                    <li class="timeline-row">
                        <span class="timeline-time"><?= esc(substr($item['start_time'], 0, 5)) ?></span>
                        <span class="client-avatar"><?= esc($initials($item['customer_first'], $item['customer_last'])) ?></span>
                        <span class="timeline-info">
                            <strong><?= esc($item['customer_first'] . ' ' . $item['customer_last']) ?></strong>
                            <span><?= esc($item['service_name']) ?> · <?= esc($item['stylist_first'] . ' ' . $item['stylist_last']) ?></span>
                        </span>
                        <span class="status <?= esc($statusClass[$item['status']] ?? 'cancelled') ?>">
                            <?= esc($statusLabel[$item['status']] ?? $item['status']) ?>
                        </span>
                    </li>
                <?php endforeach ?>
            </ol>
        <?php endif ?>
    </section>

    <div class="stack">
        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">POPULAR</span>
                    <h3>Top services</h3>
                </div>
            </div>

            <?php if (empty($topServices)): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= icon('scissors') ?></span>
                    <strong>No bookings yet</strong>
                    <p>Service rankings appear once clients start booking.</p>
                </div>
            <?php else: ?>
                <ol class="rank-list">
                    <?php foreach ($topServices as $index => $service): ?>
                        <li class="rank-row">
                            <span class="rank-number"><?= esc(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                            <span class="rank-info">
                                <strong><?= esc($service['name']) ?></strong>
                                <span><?= esc($service['bookings']) ?> booking<?= (int) $service['bookings'] === 1 ? '' : 's' ?></span>
                            </span>
                            <span class="rank-price">₱<?= esc(number_format((float) $service['price'], 2)) ?></span>
                        </li>
                    <?php endforeach ?>
                </ol>
            <?php endif ?>
        </section>

        <section class="panel policy-panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">RESERVATION POLICY</span>
                    <h3>Payment &amp; attendance</h3>
                </div>
            </div>
            <div class="policy-row">
                <div><strong>Required deposit</strong><p>20% of the service price confirms a booking.</p></div>
                <b>20%</b>
            </div>
            <div class="policy-row">
                <div><strong>Payment hold</strong><p>Unpaid slots expire 15 minutes after booking.</p></div>
                <b>15 min</b>
            </div>
            <div class="policy-row">
                <div><strong>Cancellation</strong><p>Refunds are reviewed before the appointment date.</p></div>
                <b>Before</b>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
