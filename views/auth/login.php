<div class="auth-header">
    <p class="eyebrow">Welcome back</p>
    <h2>Sign in to your workspace</h2>
    <p>Access QR campaigns, analytics, exports, and team controls.</p>
</div>

<form method="POST" action="<?= e(app_url('login')) ?>" class="stack-form">
    <?= csrf_field() ?>
    <label>
        <span>Email address</span>
        <input type="email" name="email" value="<?= e((string) old('email')) ?>" required>
    </label>
    <label>
        <span>Password</span>
        <input type="password" name="password" required>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Login</button>
</form>

<p class="form-switch">Need an account? <a href="<?= e(app_url('register')) ?>">Create one</a></p>
