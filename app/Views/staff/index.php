<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">TEAM</span>
        <h1>Staff</h1>
        <p>Salon professionals and their qualifications.</p>
    </div>
</div>

<?php if ($staff === []): ?>
    <div class="panel"><div class="empty-state">No stylists yet. Run the seeder to add demo staff.</div></div>
<?php else: ?>
    <div class="staff-grid">
        <?php foreach ($staff as $member): ?>
            <div class="staff-card">
                <div class="staff-avatar"><?= esc(strtoupper(substr($member['first_name'], 0, 1) . substr($member['last_name'], 0, 1))) ?></div>
                <h3><?= esc($member['first_name'] . ' ' . $member['last_name']) ?></h3>
                <p><?= esc($member['email']) ?></p>
                <p><?= esc($member['phone']) ?></p>
                <p><?= esc(implode(', ', $skillMap[$member['id']] ?? [])) ?: 'No services assigned' ?></p>
                <span class="staff-available"><?= esc($dayMap[$member['id']] ?? 0) ?> working day(s)</span>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
