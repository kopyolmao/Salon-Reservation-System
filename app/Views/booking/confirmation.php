<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h1 class="h4">Booking received</h1>
                <p class="text-muted">Your slot is held as <strong>pending payment</strong>. Keep this reference:</p>

                <p class="fs-5"><span class="badge bg-dark"><?= esc($appointment['reference_number']) ?></span></p>

                <dl class="row mb-0">
                    <dt class="col-sm-4">Service</dt>
                    <dd class="col-sm-8"><?= esc($service['name'] ?? '') ?></dd>

                    <dt class="col-sm-4">Stylist</dt>
                    <dd class="col-sm-8"><?= esc(trim(($stylist['first_name'] ?? '') . ' ' . ($stylist['last_name'] ?? ''))) ?></dd>

                    <dt class="col-sm-4">Date</dt>
                    <dd class="col-sm-8"><?= esc(date('l, F j, Y', strtotime($appointment['appointment_date']))) ?></dd>

                    <dt class="col-sm-4">Time</dt>
                    <dd class="col-sm-8">
                        <?= esc(substr($appointment['start_time'], 0, 5)) ?> &ndash;
                        <?= esc(substr($appointment['end_time'], 0, 5)) ?>
                    </dd>

                    <?php if ($transaction): ?>
                        <dt class="col-sm-4">Total</dt>
                        <dd class="col-sm-8">PHP <?= esc(number_format((float) $transaction['total_amount'], 2)) ?></dd>

                        <dt class="col-sm-4">Deposit due</dt>
                        <dd class="col-sm-8">
                            PHP <?= esc(number_format((float) $transaction['deposit_amount'], 2)) ?>
                            (<?= esc(number_format((float) $transaction['deposit_percentage'], 2)) ?>%)
                        </dd>

                        <dt class="col-sm-4">Balance after deposit</dt>
                        <dd class="col-sm-8">PHP <?= esc(number_format((float) $transaction['remaining_balance'], 2)) ?></dd>
                    <?php endif ?>
                </dl>

                <a class="btn btn-dark mt-3" href="/book">Book another appointment</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
