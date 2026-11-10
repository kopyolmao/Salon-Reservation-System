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
        <a class="primary-btn" href="/my-appointments">My Bookings</a>
        <?php if ($isStaff || $isStylist): ?>
            <a class="primary-btn" href="/appointments">Manage Appointments</a>
        <?php endif ?>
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
        <form method="get" action="/appointments">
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
                                    <form class="action-form" method="post" action="/appointments/<?= esc($appointment['id']) ?>/status">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="in_progress">
                                        <button class="action-btn check" type="submit">Check in</button>
                                    </form>
                                <?php endif ?>
                                <?php if (($isStaff || $isStylist) && $appointment['status'] === 'in_progress'): ?>
                                    <form class="action-form" method="post" action="/appointments/<?= esc($appointment['id']) ?>/status">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="completed">
                                        <button class="action-btn complete" type="submit">Complete</button>
                                    </form>
                                <?php endif ?>
                                <?php if ($isStaff && in_array($appointment['status'], ['pending_payment', 'confirmed'], true)): ?>
                                    <form class="action-form" method="post" action="/appointments/<?= esc($appointment['id']) ?>/status">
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

<?php if ($role === 'customer'): ?>
<div class="schedule-flow" style="margin-top: 32px; padding: 24px; background: var(--auth-ivory); border: 1px solid var(--auth-border); border-radius: 15px;">
    <div class="page-heading" style="margin-bottom: 16px;">
        <span class="eyebrow">SCHEDULE</span>
        <h1>Book an appointment</h1>
    </div>
    <p>Follow the booking progression to reserve your slot.</p>
    <ol class="flow-steps" style="display: flex; gap: 16px; margin: 16px 0; flex-wrap: wrap;">
        <li class="flow-step <?= !$slots ? 'completed' : '' ?>><span>1</span>Select service</li>
        <li class="flow-step <?= $slots ? 'completed' : '' ?>><span>2</span>Select date</li>
        <li class="flow-step <?= !empty($availableSlots) ? 'completed' : '' ?>><span>3</span>Select stylist & time</li>
        <li class="flow-step <?= $confirmed ? 'completed' : '' ?>><span>4</span>Review reservation</li>
        <li class="flow-step"><span>5</span>Confirm reservation</li>
    </ol>

    <?= $service ?>
    <?php if ($service): ?>
        <form method="get" action="/appointments/schedule" class="mb-4">
            <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
            <input type="date" name="date" value="<?= esc($date) ?>" min="<?= esc(date('Y-m-d')) ?>" required>
            <button class="primary-btn small" type="submit">Show available dates →</button>
        </form>
    <?php endif ?>

    <?php if (! $service): ?><p>Please select a service first.<p><?php endif ?>
    <?php if ($date && ! $service): ?><p>Please select a date.<p><?php endif ?>

    <?php if (! empty($availableSlots) || ! empty($slots)): ?>
        <div class="slot-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px;">
            <?php foreach ($availableSlots as $slot): ?>
                <label class="slot-option" style="border: 1px solid var(--border); border-radius: 8px; padding: 12px; text-align: center;">
                    <input type="radio" name="slot" value="<?= esc($slot['start_time']) ?>" required>
                    <span><?= esc($slot['start_time']) ?> – <?= esc($slot['end_time']) ?>\n<small><?= esc($slot['stylist_name']) ?></small></span>
                </label>
            <?php endforeach ?>
            <?php foreach ($slots as $slot): ?>
                <label class="slot-option" style="border: 1px solid var(--border); border-radius: 8px; padding: 12px; text-align: center; background: var(--auth-champagne); color: var(--auth-ink);">
                    <input type="radio" name="slot" value="<?= esc($slot['start_time']) ?>" disabled>
                    <span><?= esc($slot['start_time']) ?> – <?= esc($slot['end_time']) ?>\n<small><?= esc($slot['stylist_name']) ?></small></span>
                </label>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <?php if (empty($availableSlots) && empty($slots)): ?><p>No slots available on this date. Try another date.<p><?php endif ?>

    <?php if (! $confirmed): ?><a class="primary-btn full-btn" href="" onclick="return false;" style="padding: 12px; margin-top: 16px; background: var(--auth-deep); color: var(--auth-ivory);">Reserve slot → (not yet implemented)</a><?php endif ?>
</div>
<?php endif ?>

<?= $this->endSection() ?>
