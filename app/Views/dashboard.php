<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1 class="h3">Dashboard</h1>
<p class="text-muted">Signed in as <strong><?= esc(session('user_name')) ?></strong> with role <strong><?= esc($role) ?></strong>.</p>
<div class="card">
    <div class="card-body">
        <p class="mb-0">Module workflows for this role are not built yet.</p>
    </div>
</div>
<?= $this->endSection() ?>
