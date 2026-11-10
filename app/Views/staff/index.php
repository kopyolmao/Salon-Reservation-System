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
            <div class="staff-card" tabindex="0" role="button" aria-label="View <?= esc($member['first_name']) . ' ' . esc($member['last_name']) ?> details">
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

<style>
.staff-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 22px;
  text-align: center;
  transition: .2s;
  height: 100%;
}

.staff-card:hover,
.staff-card:focus-visible {
  border-color: var(--champagne);
  box-shadow: 0 8px 25px rgba(198, 161, 107, 0.15);
}

.staff-card:focus {
  outline: 2px solid var(--champagne);
  outline-offset: 2px;
}

.staff-avatar {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  margin: 0 auto 12px;
  background: #e7dbcd;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: "Playfair Display", serif;
  font-size: 22px;
  color: #65584b;
}
</style>
<?= $this->endSection() ?>
