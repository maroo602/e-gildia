<?php
declare(strict_types=1);

$json = static fn ($v): string => json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$asset = static fn (string $f): string => "materialy/$f?v=" . (@filemtime(__DIR__ . "/../materialy/$f") ?: 0);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>e-Gildia - System Zarządzania Zadaniami</title>
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script crossorigin src="https://unpkg.com/react@18.3.1/umd/react.production.min.js"></script>
    <script crossorigin src="https://unpkg.com/react-dom@18.3.1/umd/react-dom.production.min.js"></script>
    <script src="https://unpkg.com/@babel/standalone@7.26.4/babel.min.js"></script>
    <link rel="icon" type="image/svg+xml" href="materialy/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= $asset('style.css') ?>">
</head>
<body class="bg-gray-100 text-gray-900 antialiased min-h-screen">
    <div id="root"></div>

    <script>
        window.REWARDS_CATALOG = <?= $json(array_values(rewards())) ?>;
        window.FANTASY_CLASSES = <?= $json(FANTASY_CLASSES) ?>;
        window.CYBERPUNK_CLASSES = <?= $json(CYBERPUNK_CLASSES) ?>;
        window.ACHIEVEMENTS = <?= $json(ACHIEVEMENTS) ?>;
        window.ON_TIME_BONUS_PERCENT = <?= (int)ON_TIME_BONUS_PERCENT ?>;
    </script>
    <script type="text/babel" src="<?= $asset('app.jsx') ?>"></script>
</body>
</html>
