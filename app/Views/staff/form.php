<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$error = static fn (string $field): string => isset($errors[$field])
    ? '<p class="form-error">' . esc($errors[$field]) . '</p>'
    : '';
$selectedServices = array_map('intval', (array) old('services', []));
$selectedDays = old('days');
$selectedDays = is_array($selectedDays) ? array_map('intval', $selectedDays) : [1, 2, 3, 4, 5, 6];
$weekdays = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'];
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">TEAM · NEW</span>
        <h1>Add staff</h1>
        <p>Create a stylist account, assign services and set the weekly shift.</p>
    </div>
    <a class="secondary-btn" href="<?= site_url('staff') ?>"><?= icon('arrow-left') ?> Back to staff</a>
</div>

<form class="panel form-panel" method="post" action="<?= site_url('staff') ?>">
    <?= csrf_field() ?>

    <div class="form-grid">
        <div class="form-group">
            <label for="first_name">First name</label>
            <input type="text" id="first_name" name="first_name" maxlength="100" required
                value="<?= esc(old('first_name')) ?>" <?= isset($errors['first_name']) ? 'aria-invalid="true"' : '' ?>>
            <?= $error('first_name') ?>
        </div>

        <div class="form-group">
            <label for="last_name">Last name</label>
            <input type="text" id="last_name" name="last_name" maxlength="100" required
                value="<?= esc(old('last_name')) ?>" <?= isset($errors['last_name']) ? 'aria-invalid="true"' : '' ?>>
            <?= $error('last_name') ?>
        </div>

        <div class="form-group">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" maxlength="191" required
                value="<?= esc(old('email')) ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
            <?= $error('email') ?>
        </div>

        <div class="form-group">
            <label for="phone">Mobile number</label>
            <input type="text" id="phone" name="phone" maxlength="30" required
                value="<?= esc(old('phone')) ?>" <?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>>
            <?= $error('phone') ?>
        </div>

        <div class="form-group">
            <label for="password">Temporary password</label>
            <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"
                <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
            <?= $error('password') ?>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirm password</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password"
                <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>>
            <?= $error('password_confirm') ?>
            <p class="form-note">Share these credentials with the staff member.</p>
        </div>

        <div class="form-group full">
            <label>Services</label>
            <div class="check-grid">
                <?php foreach ($services as $service): ?>
                    <label class="check-option" for="service-<?= esc($service['id']) ?>">
                        <input type="checkbox" id="service-<?= esc($service['id']) ?>" name="services[]" value="<?= esc($service['id']) ?>"
                            <?= in_array((int) $service['id'], $selectedServices, true) ? 'checked' : '' ?>>
                        <span><?= esc($service['name']) ?></span>
                    </label>
                <?php endforeach ?>
            </div>
            <?= $error('services') ?>
        </div>

        <div class="form-group full">
            <label>Working days</label>
            <div class="check-grid check-days">
                <?php foreach ($weekdays as $value => $label): ?>
                    <label class="check-option" for="day-<?= esc($value) ?>">
                        <input type="checkbox" id="day-<?= esc($value) ?>" name="days[]" value="<?= esc($value) ?>"
                            <?= in_array($value, $selectedDays, true) ? 'checked' : '' ?>>
                        <span><?= esc($label) ?></span>
                    </label>
                <?php endforeach ?>
            </div>
            <?= $error('days') ?>
        </div>

        <div class="form-group">
            <label for="shift_start">Shift start</label>
            <input type="time" id="shift_start" name="shift_start" required value="<?= esc(old('shift_start', '10:00')) ?>">
        </div>

        <div class="form-group">
            <label for="shift_end">Shift end</label>
            <input type="time" id="shift_end" name="shift_end" required value="<?= esc(old('shift_end', '19:00')) ?>">
            <?= $error('shift') ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="primary-btn" type="submit"><?= icon('check') ?> Add staff</button>
        <a class="secondary-btn" href="<?= site_url('staff') ?>">Cancel</a>
    </div>
</form>
<?= $this->endSection() ?>
