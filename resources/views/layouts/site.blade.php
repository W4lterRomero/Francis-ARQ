<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f3ee">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <title>{{ $title ?? 'FRANCIS — Obra' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
{{-- Always the daylight theme: this page is read outdoors. --}}
<body class="antialiased"
      x-data="{ toast: null, timer: null, online: navigator.onLine }"
      @online.window="online = true"
      @offline.window="online = false"
      @toast.window="toast = $event.detail; clearTimeout(timer); timer = setTimeout(() => toast = null, 2600)">
    <div x-show="!online" x-cloak role="status" class="sticky top-0 z-50 px-4 py-3 text-center text-base font-semibold text-white" style="background-color: var(--danger);">
        Sin internet. Lo que toques ahora no se guarda.
    </div>
    {{ $slot }}
    <div x-show="toast" x-cloak role="status" class="fixed inset-x-0 bottom-28 z-[70] flex justify-center px-4">
        <span x-text="toast?.message" class="rounded-lg px-5 py-3 text-base font-medium shadow-lg"
              :style="toast?.type === 'error' ? 'background: var(--danger); color: #fff' : 'background: var(--text); color: var(--bg)'"></span>
    </div>
    @livewireScripts
</body>
</html>
