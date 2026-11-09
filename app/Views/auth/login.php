<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="auth-wrap">
    <div class="auth-card">
        <span class="eyebrow">WELCOME BACK</span>
        <h1>Sign in</h1>
        <p class="auth-link" style="text-align:left;margin:6px 0 20px;">Access your salon workspace.</p>
        <form method="post" action="/login">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button class="primary-btn" type="submit">Sign in</button>
        </form>
        <p class="auth-link">No account? <a href="/register">Register as a customer</a>.</p>
    </div>
</div>
<?= $this->endSection() ?>
