<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Error</title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="error-screen">
<div class="error-card">
    <p class="eyebrow">500</p>
    <h1>Something went wrong</h1>
    <p>The application hit an unexpected error. Please try again shortly.</p>
    <a class="btn btn-primary" href="<?= e(app_url('dashboard')) ?>">Back to dashboard</a>
</div>
</body>
</html>
