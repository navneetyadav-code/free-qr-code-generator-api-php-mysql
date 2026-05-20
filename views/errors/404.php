<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Not Found</title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="error-screen">
<div class="error-card">
    <p class="eyebrow">404</p>
    <h1>Page not found</h1>
    <p>The page you requested does not exist or may have been moved.</p>
    <a class="btn btn-primary" href="<?= e(app_url('dashboard')) ?>">Back to dashboard</a>
</div>
</body>
</html>
