<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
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
    'no_show' => 'cancelled',
];
$statusLabel = [
    'pending_payment' => 'Pending Payment',
    'confirmed' => 'Confirmed',
    'in_progress' => 'In Progress',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
    'expired' => 'Expired',
    'no_show' => 'No-show',
];
?>
<div class="dash">
    <div class="page-heading dash-heading">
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

    <section class="dash-feature dash-feature-compact" aria-labelledby="studio-statement">
        <div class="dash-feature-copy">
            <span class="eyebrow">LUMÉ BEAUTY STUDIO</span>
            <h2 id="studio-statement">Every detail, <em>in place.</em></h2>
        </div>

        <dl class="dash-figures">
            <div>
                <dt>Today</dt>
                <dd><?= esc($todayCount) ?></dd>
            </div>
            <div>
                <dt>Confirmed</dt>
                <dd><?= esc($confirmed) ?></dd>
            </div>
            <div>
                <dt>Awaiting payment</dt>
                <dd><?= esc($pending) ?></dd>
            </div>
            <div>
                <dt>Deposits today</dt>
                <dd>₱<?= esc(number_format((float) $deposits, 2)) ?></dd>
            </div>
        </dl>
    </section>

    <div class="content-grid">
        <section class="panel">
            <div class="panel-header">
                <div>
                    <span class="eyebrow">TODAY</span>
                    <h3>Studio schedule</h3>
                </div>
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
</div>
<?= $this->endSection() ?>
