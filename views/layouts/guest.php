<?php
$pageTitle = $pageTitle ?? config('app.name');
$isAuthPage = str_contains(str_replace('\\', '/', $viewFile), '/views/auth/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="guest-shell" data-theme-shell>
<div class="guest-grid">
    <section class="guest-hero">
        <p class="eyebrow">QR management</p>
        <h1>Clean tools for QR campaigns, tracking, exports, and verification.</h1>
        <p>Fast enough for everyday work, clear enough for teams, and lightweight enough for XAMPP or shared hosting.</p>
        <div class="hero-pills">
            <span>Static QR</span>
            <span>Dynamic QR</span>
            <span>Analytics</span>
            <span>Verification</span>
        </div>
    </section>

    <section class="guest-card">
        <div class="guest-card-head">
            <div>
                <h2><?= e(config('app.name')) ?></h2>
                <p><?= e($isAuthPage ? 'Sign in to continue.' : 'Public page') ?></p>
            </div>
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode">
                <span data-theme-label>Dark mode</span>
            </button>
        </div>
        <?php require base_path('views/partials/alerts.php'); ?>
        <?php require $viewFile; ?>
    </section>
</div>

<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
<?php \App\Core\Session::forget('_old_input'); ?>
