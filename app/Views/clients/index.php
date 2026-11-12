<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">CUSTOMERS</span>
        <h1>Clients</h1>
        <p>Registered salon clients and their reservation history.</p>
    </div>
    <span class="heading-count"><?= esc(count($customers)) ?> client<?= count($customers) === 1 ? '' : 's' ?></span>
</div>

<?php if ($customers === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= icon('users') ?></span>
            <strong>No registered clients</strong>
            <p>Clients appear here after they create an account.</p>
        </div>
    </div>
<?php else: ?>
    <div class="clients-grid">
        <?php foreach ($customers as $customer): ?>
            <article class="client-card" aria-label="<?= esc($customer['first_name'] . ' ' . $customer['last_name']) ?> details">
                <div class="client-card-head">
                    <span class="big-avatar" aria-hidden="true"><?= esc(strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1))) ?></span>
                    <span class="client-card-count"><?= esc($countMap[$customer['id']] ?? 0) ?> booking<?= (int) ($countMap[$customer['id']] ?? 0) === 1 ? '' : 's' ?></span>
                </div>
                <h3><?= esc($customer['first_name'] . ' ' . $customer['last_name']) ?></h3>
                <ul class="contact-list">
                    <li><?= icon('pin') ?><span><?= esc($customer['email']) ?></span></li>
                    <li><?= icon('info') ?><span><?= esc($customer['phone'] ?: 'No phone on file') ?></span></li>
                </ul>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
