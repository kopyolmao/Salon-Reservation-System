<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h1 class="h4 mb-3">Create customer account</h1>
                <form method="post" action="/register">
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="first_name">First name</label>
                            <input class="form-control" id="first_name" name="first_name" value="<?= esc(old('first_name')) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="last_name">Last name</label>
                            <input class="form-control" id="last_name" name="last_name" value="<?= esc(old('last_name')) ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="phone">Phone</label>
                        <input class="form-control" id="phone" name="phone" value="<?= esc(old('phone')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" id="password" name="password" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirm">Confirm password</label>
                        <input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="8" required>
                    </div>
                    <button class="btn btn-dark w-100" type="submit">Register</button>
                </form>
                <p class="mt-3 mb-0 small">Already registered? <a href="/login">Sign in</a>.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
