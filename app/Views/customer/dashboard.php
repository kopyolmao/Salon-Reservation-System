<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$greeting = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 18 ? 'Good afternoon' : 'Good evening');
$firstName = explode(' ', trim((string) session('user_name')))[0] ?: 'there';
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
$paymentLabel = [
    'unpaid' => 'Deposit due',
    'checkout_pending' => 'Checkout open',
    'deposit_paid' => 'Deposit paid',
    'fully_paid' => 'Fully paid',
    'payment_failed' => 'Payment failed',
    'expired' => 'Expired',
    'refund_pending' => 'Refund pending',
    'partially_refunded' => 'Partially refunded',
    'refunded' => 'Refunded',
];
$otherDue = array_values(array_filter($due, static fn (array $row): bool => ! $upcoming || (int) $row['id'] !== (int) $upcoming['id']));
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">MY ACCOUNT · <?= esc(date('l, F j')) ?></span>
        <h1><?= esc($greeting) ?>, <?= esc($firstName) ?>.</h1>
        <p>Your next visit, payments and recent bookings.</p>
    </div>
    <a class="primary-btn" href="<?= site_url('book') ?>">
        <?= icon('plus') ?>
        Book appointment
    </a>
</div>

<div class="customer-grid">
    <div class="stack">
        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">UPCOMING</span>
                    <h3>Your next appointment</h3>
                </div>
                <a class="text-btn" href="<?= site_url('appointments') ?>">All bookings <?= icon('arrow-right') ?></a>
            </div>

            <?php if (! $upcoming): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= icon('sparkle') ?></span>
                    <strong>No upcoming appointments</strong>
                    <p>Choose a service and a time that suits you.</p>
                    <a class="primary-btn" href="<?= site_url('book') ?>">Book an appointment</a>
                </div>
            <?php else: ?>
                <article class="appointment-ticket">
                    <div class="ticket-date" aria-hidden="true">
                        <span><?= esc(date('D', strtotime($upcoming['appointment_date']))) ?></span>
                        <strong><?= esc(date('j', strtotime($upcoming['appointment_date']))) ?></strong>
                        <span><?= esc(date('M', strtotime($upcoming['appointment_date']))) ?></span>
                    </div>

                    <div class="ticket-body">
                        <div class="ticket-head">
                            <div>
                                <h4><?= esc($upcoming['service_name']) ?></h4>
                                <p>with <?= esc($upcoming['stylist_first'] . ' ' . $upcoming['stylist_last']) ?></p>
                            </div>
                            <span class="status <?= esc($statusClass[$upcoming['status']] ?? 'cancelled') ?>">
                                <?= esc($statusLabel[$upcoming['status']] ?? $upcoming['status']) ?>
                            </span>
                        </div>

                        <div class="ticket-meta">
                            <span><?= icon('clock') ?> <?= esc(substr($upcoming['start_time'], 0, 5)) ?> – <?= esc(substr($upcoming['end_time'], 0, 5)) ?></span>
                            <span><?= icon('calendar') ?> <?= esc(date('l, M j, Y', strtotime($upcoming['appointment_date']))) ?></span>
                            <span><?= icon('wallet') ?> <?= esc($paymentLabel[$upcoming['payment_status']] ?? 'Unpaid') ?><?= in_array($upcoming['payment_status'], ['unpaid', 'checkout_pending', 'payment_failed'], true) ? ' · ₱' . esc(number_format((float) $upcoming['deposit_amount'], 2)) : '' ?></span>
                        </div>

                        <div class="ticket-actions">
                            <?php if ($upcoming['status'] === 'pending_payment'): ?>
                                <a class="primary-btn" href="<?= site_url('payments/' . $upcoming['id']) ?>">Pay deposit</a>
                            <?php endif ?>
                            <a class="secondary-btn" href="<?= site_url('payments/' . $upcoming['id']) ?>">View details</a>
                        </div>
                    </div>
                </article>
            <?php endif ?>
        </section>

        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">HISTORY</span>
                    <h3>Recent bookings</h3>
                </div>
                <a class="text-btn" href="<?= site_url('appointments') ?>">View all <?= icon('arrow-right') ?></a>
            </div>

            <?php if ($recent === []): ?>
                <div class="empty-state">
                    <span class="empty-icon"><?= icon('receipt') ?></span>
                    <strong>No history yet</strong>
                    <p>Your reservation history will appear here.</p>
                </div>
            <?php else: ?>
                <ul class="history-list">
                    <?php foreach ($recent as $item): ?>
                        <li class="history-row">
                            <span class="history-date">
                                <strong><?= esc(date('M j', strtotime($item['appointment_date']))) ?></strong>
                                <span><?= esc(substr($item['start_time'], 0, 5)) ?></span>
                            </span>
                            <span class="history-info">
                                <strong><?= esc($item['service_name']) ?></strong>
                                <span>with <?= esc($item['stylist_first'] . ' ' . $item['stylist_last']) ?></span>
                            </span>
                            <span class="status <?= esc($statusClass[$item['status']] ?? 'cancelled') ?>">
                                <?= esc($statusLabel[$item['status']] ?? $item['status']) ?>
                            </span>
                            <a class="icon-link" href="<?= site_url('payments/' . $item['id']) ?>" aria-label="View details for <?= esc($item['service_name']) ?>">
                                <?= icon('chevron-right') ?>
                            </a>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>
    </div>

    <aside class="stack">
        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">PAYMENTS</span>
                    <h3>Deposits due</h3>
                </div>
                <strong class="amount-figure">₱<?= esc(number_format((float) $dueTotal, 2)) ?></strong>
            </div>

            <?php if ($otherDue === []): ?>
                <p class="muted-note">Nothing outstanding. Every reservation is settled.</p>
            <?php else: ?>
                <ul class="due-list">
                    <?php foreach ($otherDue as $item): ?>
                        <li class="due-row">
                            <span class="due-info">
                                <strong><?= esc($item['service_name']) ?></strong>
                                <span><?= esc(date('M j, Y', strtotime($item['appointment_date']))) ?> · ₱<?= esc(number_format((float) $item['deposit_amount'], 2)) ?></span>
                            </span>
                            <a class="action-btn check" href="<?= site_url('payments/' . $item['id']) ?>">Pay</a>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </section>

        <section class="panel studio-note">
            <span class="eyebrow">THE STUDIO</span>
            <h3>Before your visit</h3>
            <ul class="note-list">
                <li><?= icon('clock') ?><span>Tuesday to Saturday, 10:00 – 19:00.</span></li>
                <li><?= icon('wallet') ?><span>A 20% deposit confirms your slot; the balance is settled in studio.</span></li>
                <li><?= icon('calendar') ?><span>Unpaid holds are released 15 minutes after booking.</span></li>
            </ul>
        </section>
    </aside>
</div>
<?= $this->endSection() ?>
