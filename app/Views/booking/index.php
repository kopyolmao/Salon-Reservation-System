<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING</span>
        <h1>Book an appointment</h1>
        <p>Choose a service to see available dates and stylists.</p>
    </div>
</div>

<?php if ($services === []): ?>
    <div class="panel"><div class="empty-state">No services are available for booking right now.</div></div>
<?php else: ?>
    <div class="services-grid">
        <?php foreach ($services as $service): ?>
            <div class="service-card">
                <div class="service-card-image">
                    <strong>₱<?= esc(number_format((float) $service['price'], 2)) ?></strong>
                    <span><?= esc($service['duration_minutes']) ?> min</span>
                </div>
                <h3><?= esc($service['name']) ?></h3>
                <p><?= esc($service['description'] ?: 'Salon service.') ?></p>
                <div class="service-card-bottom">
                    <a class="primary-btn" href="/book/<?= esc($service['id'], 'url') ?>">Choose date</a>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>

<div class="reservation-table-section" style="margin-top: 32px;">
    <div class="page-heading" style="margin-bottom: 24px;">
        <div>
            <span class="eyebrow">MY BOOKINGS</span>
            <h1>My Reservations</h1>
        </div>
        <p>Manage your salon appointments</p>
    </div>

    <div class="info-banner">
        <div class="info-symbol">ℹ</div>
        <strong>Search by service or booking reference</strong>
        <p>Filter by status below</p>
    </div>

    <form method="get" action="/my-bookings" class="meta-row" style="margin: 16px 0; flex-wrap: wrap; gap: 12px;">
        <select name="status" class="meta-pill" onchange="this.form.submit()">
            <option value="" <?= (!isset($statusFilter) || $statusFilter === '') ? 'selected' : '' ?>>
                All statuses
            </option>
            <option value="confirmed" <?= (isset($statusFilter) && $statusFilter === 'confirmed') ? 'selected' : '' ?>>
                Confirmed
            </option>
            <option value="pending_payment" <?= (isset($statusFilter) && $statusFilter === 'pending_payment') ? 'selected' : '' ?>>
                Pending Payment
            </option>
            <option value="cancelled" <?= (isset($statusFilter) && $statusFilter === 'cancelled') ? 'selected' : '' ?>>
                Cancelled
            </option>
        </select>
    </form>

    <?php if ($bookings === []): ?>
        <div class="empty-state">No bookings found.
            <?= $statusFilter ? "Try adjusting the filter above." : '' ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Stylist</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Total</th>
                        <th>Deposit</th>
                        <th>Payment Status</th>
                        <th>Booking Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?= esc($booking['service_name']) ?></td>
                            <td><?= esc($booking['stylist_first'] . ' ' . $booking['stylist_last']) ?></td>
                            <td><?= esc(date('M j, Y', strtotime($booking['appointment_date']))) ?></td>
                            <td><?= esc(substr($booking['start_time'], 0, 5)) ?> – <?= esc(substr($booking['end_time'], 0, 5)) ?></td>
                            <td>₱<?= esc(number_format((float) $booking['price'] ?? 0, 2)) ?></td>
                            <td>₱<?= esc(number_format((float) $booking['deposit_amount'] ?? $booking['price'] * 0.2, 2)) ?></td>
                            <td>
                                <span class="payment-status <?= $booking['payment_status'] ?? 'unpaid' ?>">
                                    <?= $statusLabel[$booking['payment_status'] ?? 'unpaid'] ?? $booking['payment_status'] ?? 'unpaid' ?>
                                </span>
                            </td>
                            <td>
                                <span class="status <?= $booking['status'] ?? 'cancelled' ?>">
                                    <?= $statusLabel[$booking['status'] ?? 'cancelled'] ?? $booking['status'] ?? 'cancelled' ?>
                                </span>
                            </td>
                            <td>
                                <a class="action-btn check" href="">View</a>
                                <?php if ($booking['status'] !== 'cancelled' && ($booking['payment_status'] ?? 'unpaid') !== 'fully_paid'): ?><a class="action-btn cancel" href="" onclick="return confirm('Cancel this reservation?')">Cancel</a><?php endif ?>
                                <a class="action-btn complete" href="" onclick="return confirm('Mark as completed?')">Complete</a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>

<?= $this->endSection() ?>
