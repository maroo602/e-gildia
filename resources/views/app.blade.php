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
    <link rel="icon" type="image/svg+xml" href="{{ asset('materialy/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Pixelify+Sans:wght@500;700&display=swap">
    <link rel="stylesheet" href="{{ asset('materialy/style.css') }}?v={{ @filemtime(public_path('materialy/style.css')) ?: 0 }}">
</head>
<body class="bg-gray-100 text-gray-900 antialiased min-h-screen">
    <div id="root"></div>

    <script>
        window.API_BASE = @json(url('/api'));
        window.ASSET_BASE = @json(asset('materialy'));
        window.REWARDS_CATALOG = @json($catalog, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        window.FANTASY_CLASSES = @json(FANTASY_CLASSES, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        window.SCIFI_CLASSES = @json(SCIFI_CLASSES, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        window.ACHIEVEMENTS = @json(ACHIEVEMENTS, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        window.ON_TIME_BONUS_PERCENT = {{ (int) ON_TIME_BONUS_PERCENT }};
        window.MAX_REWARD_VALUE = {{ (int) MAX_REWARD_VALUE }};
        window.APP_VERSION = @json(APP_VERSION);
        window.SEASON_DEFAULT_DAYS = {{ (int) SEASON_DEFAULT_DAYS }};
        window.PASSWORD_MIN_LENGTH = {{ (int) PASSWORD_MIN_LENGTH }};
        window.REFRESH_SECONDS = {{ (int) REFRESH_SECONDS }};
        window.MAIL_LOG_HINT = 'storage/app/poczta.log.php';
    </script>
    <script type="text/babel" src="{{ asset('materialy/app.jsx') }}?v={{ @filemtime(public_path('materialy/app.jsx')) ?: 0 }}"></script>
</body>
</html>
