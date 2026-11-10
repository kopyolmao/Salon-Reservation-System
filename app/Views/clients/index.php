<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">CUSTOMERS</span>
        <h1>Clients</h1>
        <p>Registered salon clients.</p>
    </div>
</div>

<?php if ($customers === []): ?>
    <div class="panel"><div class="empty-state">No registered clients yet.</div></div>
<?php else: ?>
    <div class="clients-grid">
        <?php foreach ($customers as $customer): ?>
            <div class="client-card" tabindex="0" role="button" aria-label="View <?= esc($customer['first_name']) . ' ' . esc($customer['last_name']) ?> details">
                <div class="big-avatar"><?= esc(strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1))) ?></div>
                <div>
                    <h3><?= esc($customer['first_name'] . ' ' . $customer['last_name']) ?></h3>
                    <p><?= esc($customer['email']) ?></p>
                    <p><?= esc($customer['phone']) ?> · <?= esc($countMap[$customer['id']] ?? 0) ?> booking(s)</p>
                </div>
            </div>
        <?php endforeach ?>
    </div>

<style>
.client-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 22px;
  transition: .2s;
  height: 100%;
}

.client-card:hover,
.client-card:focus-visible {
  border-color: var(--champagne);
  box-shadow: 0 8px 25px rgba(198, 161, 107, 0.15);
}

.client-card:focus {
  outline: 2px solid var(--champagne);
  outline-offset: 2px;
}

.big-avatar {
  width: 50px;
  height: 50px;
  border-radius: 50%;
  flex-shrink: 0;
  background: #e7dbcd;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  color: #65584b;
}
</style>
<?php endif ?>
<?= $this->endSection() ?>
