<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php $errors = session('errors') ?? []; ?>

<div class="auth-form-head">
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-subtitle">Sign in to manage your bookings and appointments at LUMÉ.</p>
</div>

<?= $this->include('auth/flash') ?>

<form class="auth-form" method="post" action="<?= site_url('login') ?>" data-auth-form>
    <?= csrf_field() ?>

    <div class="auth-field">
        <label for="email">Email address</label>
        <input
            class="auth-input"
            type="email"
            id="email"
            name="email"
            value="<?= esc(old('email')) ?>"
            placeholder="Enter your email"
            autocomplete="email"
            inputmode="email"
            spellcheck="false"
            required
            <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
        >
        <?php if (isset($errors['email'])): ?>
            <p class="auth-error" id="email-error"><?= esc($errors['email']) ?></p>
        <?php endif ?>
    </div>

    <div class="auth-field">
        <label for="password">Password</label>
        <div class="auth-password">
            <input
                class="auth-input"
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
                <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="password-error"' : '' ?>
            >
            <button class="auth-password-toggle" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false">
                <svg class="auth-icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path d="M2.5 12S6 5.75 12 5.75 21.5 12 21.5 12 18 18.25 12 18.25 2.5 12 2.5 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg class="auth-icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path d="M2.5 12S6 5.75 12 5.75 21.5 12 21.5 12 18 18.25 12 18.25 2.5 12 2.5 12Z"/>
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M4 4l16 16"/>
                </svg>
            </button>
        </div>
        <?php if (isset($errors['password'])): ?>
            <p class="auth-error" id="password-error"><?= esc($errors['password']) ?></p>
        <?php endif ?>
    </div>

    <button class="auth-submit" type="submit" data-loading-label="Signing in…">
        <span class="auth-submit-spinner" aria-hidden="true"></span>
        <span class="auth-submit-label">Sign in</span>
    </button>
</form>

<p class="auth-alt">New to LUMÉ? <a href="<?= site_url('register') ?>">Create an account</a></p>
<?= $this->endSection() ?>
