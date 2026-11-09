<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<p class="mb-2"><a href="/book">&larr; All services</a></p>
<h1 class="h3"><?= esc($service['name']) ?></h1>
<p class="text-muted">
    <?= esc($service['duration_minutes']) ?> minutes &middot;
    PHP <?= esc(number_format((float) $service['price'], 2)) ?> &middot;
    20% deposit required to confirm
</p>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/book/<?= esc($service['id'], 'url') ?>" class="row g-2 align-items-end">
            <div class="col-sm-4">
                <label class="form-label" for="date">Appointment date</label>
                <input class="form-control" type="date" id="date" name="date"
                       value="<?= esc($date) ?>" min="<?= esc(date('Y-m-d')) ?>" required>
            </div>
            <div class="col-sm-auto">
                <button class="btn btn-dark" type="submit">Show slots</button>
            </div>
        </form>
    </div>
</div>

<?php if ($slots === []): ?>
    <div class="alert alert-info">No slots are available on this date. Try another date.</div>
<?php else: ?>
    <form method="post" action="/book">
        <?= csrf_field() ?>
        <input type="hidden" name="service_id" value="<?= esc($service['id']) ?>">
        <input type="hidden" name="appointment_date" value="<?= esc($date) ?>">

        <div class="card">
            <div class="card-header bg-white">
                <strong><?= esc(count($slots)) ?></strong> available slot(s) on <?= esc(date('l, F j, Y', strtotime($date))) ?>
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach ($slots as $slot): ?>
                    <?php $value = $slot['stylist_id'] . '|' . $slot['start_time']; ?>
                    <li class="list-group-item">
                        <input class="form-check-input me-2" type="radio" name="slot"
                               id="slot-<?= esc($slot['stylist_id']) ?>-<?= esc(str_replace(':', '', $slot['start_time'])) ?>"
                               value="<?= esc($value) ?>"
                               <?= old('slot') === $value ? 'checked' : '' ?> required>
                        <label class="form-check-label"
                               for="slot-<?= esc($slot['stylist_id']) ?>-<?= esc(str_replace(':', '', $slot['start_time'])) ?>">
                            <?= esc($slot['start_time']) ?> &ndash; <?= esc($slot['end_time']) ?>
                            with <strong><?= esc($slot['stylist_name']) ?></strong>
                        </label>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="card-footer bg-white">
                <button class="btn btn-dark" type="submit">Reserve this slot</button>
            </div>
        </div>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
