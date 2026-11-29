<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="AtmosMonitor — real-time air quality monitoring.">

        <title inertia>{{ config('app.name', 'AtmosMonitor') }}</title>

        @fonts
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        @inertia
    </body>
</html>
