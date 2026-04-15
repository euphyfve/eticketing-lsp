<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? config('app.name');
$screen = $screen ?? 'login';
$bodyClass = $bodyClass ?? '';
$flashes = consume_flash();
$clientContext = array_merge(
    [
        'screen' => $screen,
        'flashes' => $flashes,
        'notification' => null,
    ],
    $clientContext ?? []
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(config('app.name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Fira+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/app.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
    <div class="page-gradient page-gradient-top"></div>
    <div class="page-gradient page-gradient-bottom"></div>
    <?php include $viewFile; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.AppContext = <?= json_encode($clientContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script src="<?= e(asset('/assets/app.js')) ?>"></script>
</body>
</html>
