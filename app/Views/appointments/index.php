<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$role = session('role');
$isCustomer = $role === 'customer';
$isStaff = in_array($role, ['superadmin', 'manager', 'receptionist'], true);
$isStylist = $role === 'stylist';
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
$paymentClass = [
    'unpaid' => '',
    'checkout_pending' => '',
    'deposit_paid' => 'paid',
    'fully_paid' => 'paid',
    'payment_failed' => '',
    'expired' => '',
    'refund_pending' => 'refunded',
    'partially_refunded' => 'refunded',
    'refunded' => 'refunded',
];
$paymentLabel = [
    'unpaid' => 'Unpaid',
    'checkout_pending' => 'Checkout open',
    'deposit_paid' => 'Deposit Paid',
    'fully_paid' => 'Paid',
    'payment_failed' => 'Failed',
    'expired' => 'Expired',
    'refund_pending' => 'Refund pending',
    'partially_refunded' => 'Partially refunded',
    'refunded' => 'Refunded',
];
?>
<div class="page-heading">
    <div>
        <span class="eyebrow"><?= $isCustomer ? 'MY BOOKINGS' : 'MANAGEMENT' ?></span>
        <h1><?= $isCustomer ? 'My Bookings' : 'Appointments' ?></h1>
        <p><?= $isCustomer ? 'Your reservations, payments and status.' : 'Manage reservations, payments and attendance.' ?></p>
    </div>
    <?php if ($isCustomer): ?>
        <a class="primary-btn" href="<?= site_url('book') ?>">+ Book Appointment</a>
    <?php endif ?>
</div>

<?php if (! $isCustomer): ?>
<div class="info-banner">
    <div class="info-symbol">i</div>
    <div>
        <strong>Deposit and status rules</strong>
        <p>A 20% deposit confirms a booking. Staff can check in confirmed clients, complete in-progress services, or cancel unpaid holds.</p>
    </div>
</div>
<?php endif ?>

<div class="table-panel">
    <div class="table-toolbar">
        <form method="get" action="<?= site_url('appointments') ?>">
            <div class="table-search">
                <span>⌕</span>
                <input type="text" name="q" placeholder="Search client or service..." value="<?= esc($q) ?>">
            </div>
            <select id="statusFilter" name="status">
                <option value="">All Statuses</option>
                <option value="pending_payment" <?= $status === 'pending_payment' ? 'selected' : '' ?>>Pending Payment</option>
                <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
            </select>
            <button class="secondary-btn" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <?php if (! $isCustomer): ?><th>CLIENT</th><?php endif ?>
                    <th>SERVICE</th>
                    <th>STAFF</th>
                    <th>DATE & TIME</th>
                    <th>PAYMENT</th>
                    <th>STATUS</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($appointments === []): ?>
                    <tr><td colspan="<?= $isCustomer ? 6 : 7 ?>"><div class="empty-state"><?= $isCustomer ? "You don't have any reservations yet." : 'No appointments found.' ?></div></td></tr>
                <?php endif ?>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <?php if (! $isCustomer): ?>
                        <td>
                            <div class="client-cell">
                                <div class="client-avatar"><?= esc(strtoupper(substr($appointment['customer_first'], 0, 1) . substr($appointment['customer_last'], 0, 1))) ?></div>
                                <div>
                                    <strong><?= esc($appointment['customer_first'] . ' ' . $appointment['customer_last']) ?></strong>
                                    <small><?= esc($appointment['customer_email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <?php endif ?>
                        <td><?= esc($appointment['service_name']) ?></td>
                        <td><?= esc($appointment['stylist_first'] . ' ' . $appointment['stylist_last']) ?></td>
                        <td>
                            <?= esc(date('M j, Y', strtotime($appointment['appointment_date']))) ?><br>
                            <span class="row-muted"><?= esc(substr($appointment['start_time'], 0, 5)) ?> – <?= esc(substr($appointment['end_time'], 0, 5)) ?></span>
                        </td>
                        <td>
                            <span class="payment-status <?= esc($paymentClass[$appointment['payment_status'] ?? 'unpaid'] ?? '') ?>">
                                <?= esc($paymentLabel[$appointment['payment_status'] ?? 'unpaid'] ?? 'Unpaid') ?>
                            </span>
                        </td>
                        <td>
                            <span class="status <?= esc($statusClass[$appointment['status']] ?? 'cancelled') ?>">
                                <?= esc($statusLabel[$appointment['status']] ?? $appointment['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($isCustomer): ?>
                                    <?php if ($appointment['status'] === 'pending_payment' && in_array($appointment['payment_status'] ?? 'unpaid', ['unpaid', 'checkout_pending', 'payment_failed'], true)): ?>
                                        <a class="action-btn check" href="<?= site_url('payments/' . $appointment['id']) ?>">Pay deposit</a>
                                    <?php else: ?>
                                        <a class="action-btn" href="<?= site_url('payments/' . $appointment['id']) ?>">Details</a>
                                    <?php endif ?>
                                    <?php if (in_array($appointment['status'], ['pending_payment', 'confirmed'], true) && $appointment['appointment_date'] >= date('Y-m-d')): ?>
                                        <form class="action-form" method="post" action="<?= site_url('appointments/' . $appointment['id'] . '/cancel') ?>" onsubmit="return confirm('Cancel this reservation?')">
                                            <?= csrf_field() ?>
                                            <button class="action-btn cancel" type="submit">Cancel</button>
                                        </form>
                                    <?php endif ?>
                                <?php else: ?>
                                    <?php if (($isStaff || $isStylist) && $appointment['status'] === 'confirmed'): ?>
                                        <form class="action-form" method="post" action="<?= site_url('appointments/' . $appointment['id'] . '/status') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="in_progress">
                                            <button class="action-btn check" type="submit">Check in</button>
                                        </form>
                                    <?php endif ?>
                                    <?php if (($isStaff || $isStylist) && $appointment['status'] === 'in_progress'): ?>
                                        <form class="action-form" method="post" action="<?= site_url('appointments/' . $appointment['id'] . '/status') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="completed">
                                            <button class="action-btn complete" type="submit">Complete</button>
                                        </form>
                                    <?php endif ?>
                                    <?php if ($isStaff && in_array($appointment['status'], ['pending_payment', 'confirmed'], true)): ?>
                                        <form class="action-form" method="post" action="<?= site_url('appointments/' . $appointment['id'] . '/status') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="cancelled">
                                            <button class="action-btn cancel" type="submit">Cancel</button>
                                        </form>
                                    <?php endif ?>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
