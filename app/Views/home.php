<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1 class="h3 mb-3">Project README</h1>
<pre class="bg-white border rounded p-3" style="white-space: pre-wrap"><?= esc($readme) ?></pre>
<?= $this->endSection() ?>
