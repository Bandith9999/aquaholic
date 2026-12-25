<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#fbfeff">
    <meta name="description" content="Aquaholic Swim Club offers swimming lessons in Phnom Penh for all ages and abilities.">
    <link rel="icon" type="image/png" href="/assets/images/logo.png">
    <link rel="apple-touch-icon" href="/assets/images/logo.png">
    {{-- English / Khmer: must run before the page shows, so Khmer readers never see English flash --}}
    <script src="/assets/js/i18n.js?v={{ filemtime(public_path('assets/js/i18n.js')) }}"></script>
    @viteReactRefresh
    @vite('resources/js/app.jsx')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
