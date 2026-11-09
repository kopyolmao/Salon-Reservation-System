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
            <div class="client-card">
                <div class="big-avatar"><?= esc(strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1))) ?></div>
                <div>
                    <h3><?= esc($customer['first_name'] . ' ' . $customer['last_name']) ?></h3>
                    <p><?= esc($customer['email']) ?></p>
                    <p><?= esc($customer['phone']) ?> · <?= esc($countMap[$customer['id']] ?? 0) ?> booking(s)</p>
                </div>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
