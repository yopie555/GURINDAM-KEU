<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F4F6FA]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ config('app.name', 'GURINDAM-KEU') }}</title>
    @routes
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#F4F6FA]">
    @inertia
</body>
</html>
