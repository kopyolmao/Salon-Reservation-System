<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">TEAM</span>
        <h1>Staff</h1>
        <p>Salon professionals, their specialties and working days.</p>
    </div>
    <span class="heading-actions">
        <span class="heading-count"><?= esc(count($staff)) ?> professional<?= count($staff) === 1 ? '' : 's' ?></span>
        <?php if ($canManage): ?>
            <a class="primary-btn" href="<?= site_url('staff/new') ?>"><?= icon('plus') ?> Add staff</a>
        <?php endif ?>
    </span>
</div>

<?php if ($staff === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= icon('team') ?></span>
            <strong>No stylists yet</strong>
            <p>Run the seeder or add staff to build the team.</p>
        </div>
    </div>
<?php else: ?>
    <div class="staff-grid">
        <?php foreach ($staff as $member): ?>
            <?php $skills = $skillMap[$member['id']] ?? []; ?>
            <article class="staff-card" aria-label="<?= esc($member['first_name'] . ' ' . $member['last_name']) ?> profile">
                <span class="staff-avatar" aria-hidden="true"><?= esc(strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1))) ?></span>
                <h3><?= esc($member['first_name'] . ' ' . $member['last_name']) ?></h3>
                <p class="staff-role">Stylist</p>

                <ul class="contact-list">
                    <li><?= icon('info') ?><span><?= esc($member['email']) ?></span></li>
                    <li><?= icon('pin') ?><span><?= esc($member['phone'] ?: 'No phone on file') ?></span></li>
                </ul>

                <div class="skill-chips">
                    <?php if ($skills === []): ?>
                        <span class="chip is-muted">No services assigned</span>
                    <?php else: ?>
                        <?php foreach ($skills as $skill): ?>
                            <span class="chip"><?= esc($skill) ?></span>
                        <?php endforeach ?>
                    <?php endif ?>
                </div>

                <span class="staff-available"><?= icon('calendar') ?> <?= esc($dayMap[$member['id']] ?? 0) ?> working day(s)</span>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
