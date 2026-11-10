<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$role = session('role');
$isStaff = in_array($role, ['superadmin', 'manager', 'receptionist'], true);
$isStylist = $role === 'stylist';
$statusClass = [
    'pending_payment' => 'pending',
    'confirmed' => 'confirmed',
    'in_progress' => 'checked',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
];
$statusLabel = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];
$paymentClass = [
    'unpaid' => '',
    'deposit_paid' => 'paid',
    'fully_paid' => 'paid',
    'refunded' => 'refunded',
];
$paymentLabel = [
    'unpaid' => 'Unpaid',
    'deposit_paid' => 'Deposit Paid',
    'fully_paid' => 'Paid',
    'refunded' => 'Refunded',
];
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">MANAGEMENT</span>
        <h1><?= $role === 'customer' ? 'My Bookings' : 'Appointments' ?></h1>
        <p><?= $role === 'customer' ? 'Your reservations and payment status.' : 'Manage reservations, payments and attendance.' ?></p>
    </div>
    <?php if ($role === 'customer'): ?>
        <a class="primary-btn" href="<?= site_url('book') ?>">+ New Booking</a>
    <?php endif ?>
</div>

<div class="info-banner">
    <div class="info-symbol">i</div>
    <div>
        <strong>Deposit and status rules</strong>
        <p>A 20% deposit confirms a booking. Staff can check in confirmed clients, complete in-progress services, or cancel unpaid holds.</p>
    </div>
</div>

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
            </select>
            <button class="secondary-btn" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>CLIENT</th>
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
                    <tr><td colspan="7"><div class="empty-state">No appointments found.</div></td></tr>
                <?php endif ?>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td>
                            <div class="client-cell">
                                <div class="client-avatar"><?= esc(strtoupper(substr($appointment['customer_first'], 0, 1) . substr($appointment['customer_last'], 0, 1))) ?></div>
                                <div>
                                    <strong><?= esc($appointment['customer_first'] . ' ' . $appointment['customer_last']) ?></strong>
                                    <small><?= esc($appointment['customer_email']) ?></small>
                                </div>
                            </div>
                        </td>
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
                                <?php if (! $isStaff && ! $isStylist): ?>
                                    <span class="row-muted">—</span>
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
