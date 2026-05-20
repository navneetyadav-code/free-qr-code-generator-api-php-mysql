<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forbidden</title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="error-screen">
<div class="error-card">
    <p class="eyebrow">403</p>
    <h1>Access denied</h1>
    <p>You do not have permission to view this page.</p>
    <a class="btn btn-primary" href="<?= e(app_url('dashboard')) ?>">Back to dashboard</a>
</div>
</body>
</html>
