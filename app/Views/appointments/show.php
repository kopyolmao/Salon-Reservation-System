<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$status = $appointment['status'];
$payment = $appointment['payment_status'] ?? 'unpaid';
$paid = in_array($payment, ['deposit_paid', 'fully_paid'], true);
$refundPending = $payment === 'refund_pending';
$statusLabels = [
    'pending_payment' => 'Awaiting deposit',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In service',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'expired' => 'Hold expired',
    'no_show' => 'No-show',
];
$statusClasses = [
    'pending_payment' => 'pending',
    'confirmed' => 'confirmed',
    'in_progress' => 'checked',
    'completed' => 'completed',
    'cancelled' => 'cancelled',
    'expired' => 'expired',
    'no_show' => 'cancelled',
];
$paymentLabels = [
    'unpaid' => 'Unpaid',
    'checkout_pending' => 'Checkout open',
    'deposit_paid' => 'Deposit paid',
    'fully_paid' => 'Paid in full',
    'payment_failed' => 'Payment failed',
    'expired' => 'Expired',
    'refund_pending' => 'Refund pending',
    'partially_refunded' => 'Partially refunded',
    'refunded' => 'Refunded',
];
$start = strtotime($appointment['appointment_date'] . ' ' . $appointment['start_time']);
$startLabel = date('l, F j, Y', $start);
$timeLabel = date('g:i A', $start) . ' – ' . date('g:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['end_time']));
$events = [];

$eventMap = [
    'created_at' => ['Booked', 'Your reservation was received.'],
    'confirmed_at' => ['Deposit confirmed', 'Your slot is secured.'],
    'started_at' => ['Service started', 'Your stylist began the appointment.'],
    'completed_at' => ['Completed', 'Thanks for visiting LUMÉ.'],
    'cancelled_at' => ['Cancelled', 'This reservation was cancelled.'],
    'expired_at' => ['Hold expired', 'The deposit deadline passed and the slot was released.'],
];

foreach ($eventMap as $column => [$label, $note]) {
    if (! empty($appointment[$column])) {
        $events[] = [
            'at' => $appointment[$column],
            'label' => $label,
            'note' => $note,
        ];
    }
}

usort($events, static fn (array $a, array $b): int => strtotime($a['at']) <=> strtotime($b['at']));
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">BOOKING · <?= esc($appointment['reference_number']) ?></span>
        <h1><?= esc($appointment['service_name']) ?></h1>
        <p><?= esc($startLabel) ?> · <?= esc($timeLabel) ?> · with <?= esc($appointment['stylist_first'] . ' ' . $appointment['stylist_last']) ?></p>
    </div>
    <a class="secondary-btn" href="<?= site_url('appointments') ?>"><?= icon('arrow-left') ?> My bookings</a>
</div>

<?php if ($status === 'cancelled'): ?>
    <div class="notice">
        <?= icon('alert') ?>
        <div>
            <strong>This reservation was cancelled.</strong>
            <p><?= $refundPending ? 'Your deposit is being processed for refund.' : 'You can book another appointment whenever you are ready.' ?></p>
        </div>
    </div>
<?php elseif ($status === 'expired'): ?>
    <div class="notice">
        <?= icon('alert') ?>
        <div>
            <strong>The deposit deadline passed.</strong>
            <p>The slot was released. Book a new appointment to reserve another time.</p>
        </div>
    </div>
<?php elseif ($status === 'no_show'): ?>
    <div class="notice">
        <?= icon('alert') ?>
        <div>
            <strong>This appointment was marked as a no-show.</strong>
            <p>The reserved time passed without a check-in. Contact the salon if you think this is wrong.</p>
        </div>
    </div>
<?php elseif ($refundPending): ?>
    <div class="notice">
        <?= icon('alert') ?>
        <div>
            <strong>This payment needs review.</strong>
            <p>It arrived after the reservation changed. The salon will contact you about a refund or a new time.</p>
        </div>
    </div>
<?php elseif ($status === 'pending_payment'): ?>
    <div class="notice info">
        <?= icon('clock') ?>
        <div>
            <strong>Your slot is held, not confirmed.</strong>
            <p>
                <?php if ($appointment['payment_expires_at']): ?>
                    Pay before <strong><?= esc(date('M j, g:i A', strtotime($appointment['payment_expires_at']))) ?></strong> to keep this time.
                <?php else: ?>
                    Pay the 20% deposit to confirm this reservation.
                <?php endif ?>
            </p>
        </div>
    </div>
<?php endif ?>

<div class="appt-layout">
    <div class="stack">
        <article class="ticket-card">
            <header class="ticket-card-head">
                <span class="brand-mark small" aria-hidden="true">L</span>
                <div>
                    <strong>LUMÉ Beauty Studio</strong>
                    <span>Reservation <?= esc($appointment['reference_number']) ?></span>
                </div>
                <span class="status <?= esc($statusClasses[$status] ?? 'cancelled') ?>"><?= esc($statusLabels[$status] ?? $status) ?></span>
            </header>

            <div class="ticket-card-body">
                <div class="receipt-row"><span>Service</span><strong><?= esc($appointment['service_name']) ?></strong></div>
                <div class="receipt-row"><span>Stylist</span><strong><?= esc($appointment['stylist_first'] . ' ' . $appointment['stylist_last']) ?></strong></div>
                <div class="receipt-row"><span>Date</span><strong><?= esc($startLabel) ?></strong></div>
                <div class="receipt-row"><span>Time</span><strong><?= esc($timeLabel) ?></strong></div>
                <div class="receipt-row"><span>Duration</span><strong><?= esc($appointment['duration_minutes']) ?> minutes</strong></div>
                <div class="receipt-row"><span>Payment</span><strong><?= esc($paymentLabels[$payment] ?? $payment) ?></strong></div>

                <div class="ticket-divider" aria-hidden="true"></div>
                <div class="receipt-row"><span>Service total</span><strong>₱<?= esc(number_format((float) $appointment['total_amount'], 2)) ?></strong></div>
                <div class="receipt-row"><span>Deposit (<?= esc((float) $appointment['deposit_percentage']) ?>%)</span><strong>₱<?= esc(number_format((float) $appointment['deposit_amount'], 2)) ?></strong></div>
                <div class="receipt-row total"><span>Balance at the studio</span><strong>₱<?= esc(number_format((float) $appointment['remaining_balance'], 2)) ?></strong></div>
            </div>

            <footer class="ticket-card-foot">
                <span><?= icon('pin') ?> Cebu · By appointment</span>
                <span><?= $paid ? 'Deposit settled' : '20% deposit policy' ?></span>
            </footer>
        </article>

        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">TIMELINE</span>
                    <h3>What has happened</h3>
                </div>
            </div>
            <ol class="appt-timeline">
                <?php foreach ($events as $event): ?>
                    <li>
                        <span class="appt-timeline-dot" aria-hidden="true"></span>
                        <div>
                            <strong><?= esc($event['label']) ?></strong>
                            <small><?= esc($event['note']) ?></small>
                        </div>
                        <time datetime="<?= esc(date('c', strtotime($event['at'])), 'attr') ?>">
                            <?= esc(date('M j, g:i A', strtotime($event['at']))) ?>
                        </time>
                    </li>
                <?php endforeach ?>
            </ol>
        </section>

        <?php if ($attempts !== []): ?>
            <section class="panel">
                <div class="panel-header">
                    <div>
                        <span class="eyebrow">PAYMENTS</span>
                        <h3>Payment attempts</h3>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Started</th>
                                <th scope="col">Amount</th>
                                <th scope="col">Result</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempts as $attempt): ?>
                                <tr>
                                    <td data-label="Started"><?= esc(date('M j, Y g:i A', strtotime($attempt['created_at']))) ?></td>
                                    <td data-label="Amount">₱<?= esc(number_format((float) $attempt['amount'], 2)) ?></td>
                                    <td data-label="Result"><?= esc(ucfirst($attempt['status'])) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif ?>
    </div>

    <aside class="stack">
        <section class="summary-card">
            <span class="eyebrow"><?= $paid ? 'DEPOSIT RECEIVED' : 'AMOUNT DUE' ?></span>
            <div class="summary-total">
                <span><?= $paid ? 'Paid to date' : (($status === 'cancelled' || $status === 'expired') ? 'No payment due' : 'Deposit due now') ?></span>
                <strong>₱<?= esc(number_format((float) $appointment['deposit_amount'], 2)) ?></strong>
            </div>

            <?php if ($paid && $appointment['paid_at']): ?>
                <p class="summary-note"><?= icon('check') ?> Paid <?= esc(date('M j, Y g:i A', strtotime($appointment['paid_at']))) ?><?= $appointment['payment_method'] ? ' via ' . esc($appointment['payment_method']) : '' ?>.</p>
            <?php elseif ($status === 'pending_payment' && $appointment['payment_expires_at']): ?>
                <p class="summary-note"><?= icon('clock') ?> Held until <?= esc(date('M j, g:i A', strtotime($appointment['payment_expires_at']))) ?>.</p>
            <?php endif ?>

            <div class="appt-actions">
                <?php if ($canPay): ?>
                    <a class="primary-btn full-btn" href="<?= site_url('payments/' . $appointment['id']) ?>">
                        <?= icon('lock') ?> Pay deposit
                    </a>
                <?php endif ?>

                <?php if ($canReschedule): ?>
                    <a class="secondary-btn full-btn" href="<?= site_url('appointments/' . $appointment['id'] . '/reschedule') ?>">
                        <?= icon('calendar') ?> Reschedule
                    </a>
                <?php endif ?>

                <a class="secondary-btn full-btn" href="<?= site_url('appointments/' . $appointment['id'] . '/calendar') ?>">
                    <?= icon('calendar') ?> Add to calendar
                </a>

                <a class="secondary-btn full-btn" href="<?= site_url('appointments/' . $appointment['id'] . '/receipt') ?>">
                    <?= icon('receipt') ?> Receipt
                </a>

                <?php if ($canCancel): ?>
                    <form class="action-form" method="post" action="<?= site_url('appointments/' . $appointment['id'] . '/cancel') ?>" onsubmit="return confirm('Cancel this reservation?<?= $paid ? ' Your deposit will be refunded.' : '' ?>')">
                        <?= csrf_field() ?>
                        <button class="action-btn cancel" type="submit">Cancel reservation</button>
                    </form>
                <?php endif ?>

                <?php if ($status === 'completed'): ?>
                    <a class="primary-btn full-btn" href="<?= site_url('book/' . $appointment['service_id']) ?>">
                        <?= icon('plus') ?> Book again
                    </a>
                <?php endif ?>
            </div>
        </section>

        <section class="panel studio-note">
            <span class="eyebrow">GOOD TO KNOW</span>
            <h3>Before your visit</h3>
            <ul class="note-list">
                <li><?= icon('clock') ?><span>Arrive a few minutes early. The balance is settled in studio.</span></li>
                <li><?= icon('calendar') ?><span>You can reschedule any confirmed visit until its start time.</span></li>
                <li><?= icon('wallet') ?><span>Cancelled deposits are returned to the original payment method.</span></li>
            </ul>
        </section>
    </aside>
</div>
<?= $this->endSection() ?>
