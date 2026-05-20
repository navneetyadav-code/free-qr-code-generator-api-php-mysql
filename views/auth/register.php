<div class="auth-header">
    <p class="eyebrow">Get started</p>
    <h2>Create your account</h2>
    <p>The first registered account becomes the administrator automatically.</p>
</div>

<form method="POST" action="<?= e(app_url('register')) ?>" class="stack-form">
    <?= csrf_field() ?>
    <label>
        <span>Full name</span>
        <input type="text" name="name" value="<?= e((string) old('name')) ?>" required>
    </label>
    <label>
        <span>Company name</span>
        <input type="text" name="company_name" value="<?= e((string) old('company_name')) ?>">
    </label>
    <label>
        <span>Email address</span>
        <input type="email" name="email" value="<?= e((string) old('email')) ?>" required>
    </label>
    <div class="grid-2">
        <label>
            <span>Password</span>
            <input type="password" name="password" required>
        </label>
        <label>
            <span>Confirm password</span>
            <input type="password" name="password_confirmation" required>
        </label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Create account</button>
</form>

<p class="form-switch">Already registered? <a href="<?= e(app_url('login')) ?>">Sign in</a></p>
