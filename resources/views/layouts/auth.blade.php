<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $title ?? config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|jetbrains-mono:400,500&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="min-h-dvh bg-canvas text-ink text-sm tracking-[-0.005em] antialiased">
        <main class="min-h-dvh flex flex-col items-center justify-center gap-5 px-4 py-10">
            <div class="flex items-center gap-2.75">
                <img class="size-9" src="{{ asset('images/logo.svg') }}" alt="">
                <div class="flex flex-col gap-px">
                    <div class="font-semibold text-[15px] tracking-[-0.02em] leading-none">ClusterDrive</div>
                    <div class="text-xs text-muted">Armazenamento unificado</div>
                </div>
            </div>

            {{ $slot }}
        </main>

        @livewireScripts
        @fluxScripts
    </body>
</html>
