<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <title>{{ $title ?? 'Obra' }}</title>
    <script src="/site-sync.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
{{-- Always the daylight theme: this page is read outdoors. --}}
<body class="lamina antialiased"
      x-data="{ toast: null, timer: null }"
      @toast.window="toast = $event.detail; clearTimeout(timer); timer = setTimeout(() => toast = null, 2600)">
    @yield('content')
    <div x-show="toast" x-cloak role="status" class="fixed inset-x-0 bottom-24 z-[70] flex justify-center px-4">
        <span x-text="toast?.message" class="rounded-lg px-5 py-3 text-base font-medium"
              :style="toast?.type === 'error' ? 'background: var(--danger); color: #fff' : 'background: var(--text); color: var(--bg)'"></span>
    </div>
    @livewireScripts
</body>
</html>
