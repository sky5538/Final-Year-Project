<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= escape_html(csrf_token()) ?>">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/app.css') ?>">
    <script>
        window.BASE_URL = "<?= BASE_URL ?>";
    </script>
</head>
<body class="shell">
