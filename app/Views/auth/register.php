<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="auth-wrap">
    <div class="auth-card">
        <span class="eyebrow">NEW CLIENT</span>
        <h1>Create account</h1>
        <p class="auth-link" style="text-align:left;margin:6px 0 20px;">Book and manage your salon appointments.</p>
        <form method="post" action="/register">
            <?= csrf_field() ?>
            <div class="detail-grid">
                <div class="form-group">
                    <label for="first_name">First name</label>
                    <input id="first_name" name="first_name" value="<?= esc(old('first_name')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last name</label>
                    <input id="last_name" name="last_name" value="<?= esc(old('last_name')) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="<?= esc(old('phone')) ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm password</label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
            </div>
            <button class="primary-btn" type="submit">Register</button>
        </form>
        <p class="auth-link">Already registered? <a href="/login">Sign in</a>.</p>
    </div>
</div>
<?= $this->endSection() ?>
