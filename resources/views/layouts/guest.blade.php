<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <title>{{ $title ?? 'FRANCIS — Estudio de Arquitectura' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="drafting-grid flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-sm">
        <div class="mb-7 flex flex-col items-center text-center">
            <img src="/icons/icon.svg" alt="FRANCIS" class="mb-4 h-12 w-12 rounded-xl border app-border">
            <h1 class="font-brand text-[26px] font-light uppercase leading-none tracking-[0.34em]">FRANCIS</h1>
            <p class="mt-2 font-brand text-[9.5px] font-medium uppercase tracking-[0.28em] app-subtle">Estudio de Arquitectura</p>
            <div class="mt-3 h-px w-10" style="background-color: var(--accent);"></div>
            <p class="mt-2 font-mono text-[10px] uppercase tracking-[0.18em] app-muted">Control de Avances · 2026</p>
        </div>
        <div class="rounded-xl p-6 shadow-2xl app-surface">
            @yield('content')
        </div>
        <p class="mt-5 text-center text-[11px] app-subtle">Diseño Residencial &amp; Comercial</p>
    </div>
</body>
</html>
