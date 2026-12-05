<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' | ' : '' }}{{ config('clinic.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('clinic.logo')) }}">
    <meta name="clinic-phone" content="{{ config('clinic.phone') }}" data-link="tel:{{ config('clinic.phone_link') }}">

    {{-- Brand colours from config/clinic.php --}}
    <style>:root { --clinic-primary: {{ config('clinic.colors.primary', '#2581cb') }}; --clinic-accent: {{ config('clinic.colors.accent', '#ff2525') }}; }</style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-slate-900 antialiased">
    <x-site-nav />

    <main class="flex-1">
        {{ $slot }}
    </main>

    <x-site-footer />
</body>
</html>
