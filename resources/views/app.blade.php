<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F7F1DE]/45">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ config('app.name', 'GURINDAM-KEU') }} — Kota Tanjungpinang</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/images/brand/icon-32.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/brand/icon-192.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/brand/icon-180.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @routes
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#F7F1DE]/40">
    @inertia
</body>
</html>
