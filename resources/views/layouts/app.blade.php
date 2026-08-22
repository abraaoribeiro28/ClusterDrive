<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|jetbrains-mono:400,500&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-dvh bg-canvas text-ink text-sm tracking-[-0.005em] antialiased">
        <x-app-sidebar />

        <flux:main class="p-0! flex flex-col h-dvh overflow-hidden">
            {{ $slot }}
        </flux:main>

        <livewire:upload-tray />

        <flux:toast />

        @livewireScripts
        @fluxScripts
    </body>
</html>
