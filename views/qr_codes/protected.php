<div class="auth-header">
    <p class="eyebrow">Protected QR Code</p>
    <h2><?= e($qrCode['name']) ?></h2>
    <p>This QR destination is password protected. Enter the access password to continue.</p>
</div>

<form method="POST" action="<?= e(app_url('protected/' . $qrCode['dynamic_token'])) ?>" class="stack-form">
    <?= csrf_field() ?>
    <label>
        <span>Access password</span>
        <input type="password" name="access_password" required>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Continue</button>
</form>
