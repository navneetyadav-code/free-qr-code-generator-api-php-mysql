<?php
$currentUser = auth();
$pageTitle = $pageTitle ?? config('app.name');
$brandName = config('app.name');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e($brandName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="app-shell" data-theme-shell>
<div class="shell-grid">
    <aside class="sidebar" id="sidebar">
        <div class="brand-block">
            <div class="brand-icon">QR</div>
            <div>
                <h1><?= e($brandName) ?></h1>
                <p class="brand-subtitle">Control panel</p>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a class="<?= is_current('/dashboard') || is_current('/') ? 'active' : '' ?>" href="<?= e(app_url('dashboard')) ?>">Dashboard</a>
            <a class="<?= is_current('/analytics') ? 'active' : '' ?>" href="<?= e(app_url('analytics')) ?>">Analytics</a>
            <a class="<?= is_current('/qr-codes') ? 'active' : '' ?>" href="<?= e(app_url('qr-codes')) ?>">QR Codes</a>
            <a class="<?= is_current('/developer/api-keys') ? 'active' : '' ?>" href="<?= e(app_url('developer/api-keys')) ?>">API Keys</a>
            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                <a class="<?= is_current('/admin/users') ? 'active' : '' ?>" href="<?= e(app_url('admin/users')) ?>">Users</a>
                <a class="<?= is_current('/settings') ? 'active' : '' ?>" href="<?= e(app_url('settings')) ?>">Settings</a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <p><?= e($currentUser['name'] ?? 'Guest') ?></p>
            <span><?= e(ucfirst((string) ($currentUser['role'] ?? 'user'))) ?> access</span>
        </div>
    </aside>

    <div class="content-wrap">
        <header class="topbar">
            <div class="topbar-heading">
                <button class="icon-btn mobile-only" type="button" data-sidebar-toggle aria-label="Toggle navigation">&#9776;</button>
                <h2><?= e($pageTitle) ?></h2>
                <p class="topbar-subtitle">Organize, track, and ship QR campaigns with less friction.</p>
            </div>
            <div class="topbar-actions">
                <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode">
                    <span data-theme-label>Dark mode</span>
                </button>
                <a class="btn btn-primary" href="<?= e(app_url('qr-codes/create')) ?>">Create QR</a>
                <form method="POST" action="<?= e(app_url('logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary">Logout</button>
                </form>
            </div>
        </header>

        <main class="page-content">
            <?php require base_path('views/partials/alerts.php'); ?>
            <?php require $viewFile; ?>
        </main>
    </div>
</div>

<script src="<?= e(asset('assets/vendor/chartjs/chart.umd.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
<?php \App\Core\Session::forget('_old_input'); ?>
