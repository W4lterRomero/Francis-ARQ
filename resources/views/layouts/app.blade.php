<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f6f3ee">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <title>{{ $title ?? 'FRANCIS — Estudio de Arquitectura · Avances 2026' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script>
        (function () {
            const pref = @json(auth()->user()?->getPreference('theme', 'light') ?? 'light');
            window.__FP_THEME__ = localStorage.getItem('fp_theme') || pref;
            document.documentElement.classList.toggle('dark', window.__FP_THEME__ === 'dark');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="antialiased selection:bg-emerald-500/30"
      x-data="{
          sidebarCollapsed: localStorage.getItem('fp_sidebar') === 'true',
          mobileMenu: false,
          userMenuOpen: false,
          projectsExpanded: true,
          theme: window.__FP_THEME__ || 'light',
          paletteOpen: false,
          paletteQuery: '',
          shortcutsOpen: false,
          quickMenuOpen: false,
          toasts: [],
          toggleSidebar() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              localStorage.setItem('fp_sidebar', this.sidebarCollapsed ? 'true' : 'false');
          },
          toggleTheme() {
              this.theme = this.theme === 'dark' ? 'light' : 'dark';
              localStorage.setItem('fp_theme', this.theme);
              document.documentElement.classList.toggle('dark', this.theme === 'dark');
          },
          pushToast(detail) {
              const id = Date.now() + Math.random();
              const item = {
                  id,
                  message: detail.message || 'Listo',
                  type: detail.type || 'info',
                  undoable: !!detail.undoable,
                  duration: detail.duration || (detail.undoable ? 5000 : 2800)
              };
              this.toasts.push(item);
              setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, item.duration);
          }
      }"
      @toast.window="pushToast($event.detail)"
      @open-palette.window="paletteOpen = true; paletteQuery = ''; $nextTick(() => $refs.paletteInput?.focus())"
      @open-shortcuts.window="shortcutsOpen = !shortcutsOpen"
      @keydown.window="
          const tag = ($event.target.tagName || '').toLowerCase();
          const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || $event.target.isContentEditable;
          if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'k') {
              $event.preventDefault();
              paletteOpen = !paletteOpen;
              if (paletteOpen) { paletteQuery = ''; $nextTick(() => $refs.paletteInput?.focus()); }
              return;
          }
          if ($event.key === 'Escape') {
              paletteOpen = false;
              shortcutsOpen = false;
              quickMenuOpen = false;
              userMenuOpen = false;
              mobileMenu = false;
              return;
          }
          if (typing) return;
          if ($event.shiftKey && $event.key === '?') {
              $event.preventDefault();
              shortcutsOpen = !shortcutsOpen;
          }
      ">

@php
    $navProjects = auth()->check()
        ? \App\Models\Project::where('user_id', auth()->id())
            ->where('status', '!=', 'archivado')
            ->withCount(['tasks', 'tasks as completed_tasks_count' => fn ($q) => $q->where('is_completed', true)])
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get()
        : collect();
@endphp

<div class="flex min-h-screen w-full">
    <!-- Mobile overlay -->
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false" class="fixed inset-0 z-40 bg-black/60 lg:hidden"></div>

    <!-- Sidebar (240px expanded / 60px collapsed) -->
    <aside :class="[
               sidebarCollapsed ? 'lg:w-[60px]' : 'lg:w-[240px]',
               mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
           ]"
           class="no-print fixed inset-y-0 left-0 z-50 flex w-[240px] shrink-0 flex-col border-r transition-all duration-150 ease-out app-surface lg:sticky lg:top-0 lg:h-screen">
        <!-- Brand: Inspired by @francis.earq watermark -->
        <div class="flex h-14 items-center justify-between border-b px-3 app-border">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 overflow-hidden" title="FRANCIS — Estudio de Arquitectura">
                <img src="/icons/icon.svg" alt="F" class="h-7 w-7 shrink-0 rounded-md">
                <div x-show="!sidebarCollapsed" class="min-w-0">
                    <div class="font-brand text-[14px] font-normal leading-none tracking-[0.26em] uppercase">FRANCIS</div>
                    <div class="mt-1 whitespace-nowrap font-brand text-[7px] font-medium uppercase tracking-[0.14em] app-subtle">Estudio de Arquitectura</div>
                </div>
            </a>
            <button @click="toggleSidebar()" title="Colapsar sidebar" class="hidden rounded p-1 app-subtle app-hover lg:block">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/>
                </svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-2 py-2.5 text-[13px]">
            <!-- Principal -->
            <div class="space-y-0.5">
                <a href="{{ route('dashboard') }}" title="Inicio"
                   class="flex items-center gap-2.5 rounded-md px-2 py-1.5 transition duration-150 {{ request()->routeIs('dashboard') ? 'bg-emerald-500/10 text-ok font-medium' : 'app-muted app-hover' }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 22V12h6v10"/></svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Inicio</span>
                </a>

                <div x-show="!sidebarCollapsed" class="pt-2">
                    <div class="mb-1 flex items-center justify-between px-2">
                        <button @click="projectsExpanded = !projectsExpanded" class="flex items-center gap-1 text-[11px] font-medium uppercase tracking-wider app-subtle hover:text-zinc-300">
                            <span>Proyectos</span>
                            <svg :class="projectsExpanded ? 'rotate-0' : '-rotate-90'" class="h-3 w-3 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <a href="{{ route('dashboard', ['crear' => 1]) }}" class="rounded px-1.5 py-0.5 text-[11px] font-medium text-ok hover:bg-emerald-500/10">+ Nuevo</a>
                    </div>
                    <div x-show="projectsExpanded" class="space-y-0.5">
                        @foreach($navProjects as $np)
                            @php
                                $pct = $np->tasks_count > 0 ? round(($np->completed_tasks_count / $np->tasks_count) * 100) : 0;
                                $isCurrent = request()->routeIs('projects.show') && optional(request()->route('project'))->id === $np->id;
                            @endphp
                            <a href="{{ route('projects.show', $np) }}" title="{{ $np->name }}"
                               class="flex items-center justify-between gap-2 rounded-md px-2 py-1 text-[12px] transition duration-150 {{ $isCurrent ? 'bg-emerald-500/10 text-ok font-medium' : 'app-muted app-hover' }}">
                                <span class="truncate">{{ $np->name }}</span>
                                <span class="font-mono text-[10.5px] tabular-nums shrink-0 {{ $pct === 100 ? 'text-ok' : ($pct > 0 ? 'text-warn' : 'app-subtle') }}">{{ $pct }}%</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Subtle divider -->
            <div class="my-3 border-t app-border"></div>

            <!-- Utilidades -->
            <div class="space-y-0.5">
                <a href="{{ route('cad-standards.index') }}" title="Estándares CAD"
                   class="flex items-center gap-2.5 rounded-md px-2 py-1.5 transition duration-150 {{ request()->routeIs('cad-standards.*') ? 'bg-emerald-500/10 text-ok font-medium' : 'app-muted app-hover' }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Estándares CAD</span>
                </a>

                <a href="{{ route('logs.index') }}" title="Logs"
                   class="flex items-center gap-2.5 rounded-md px-2 py-1.5 transition duration-150 {{ request()->routeIs('logs.*') ? 'bg-emerald-500/10 text-ok font-medium' : 'app-muted app-hover' }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5M12 7v5l4 2"/></svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Logs</span>
                </a>

                <a href="{{ route('trash.index') }}" title="Papelera"
                   class="flex items-center gap-2.5 rounded-md px-2 py-1.5 transition duration-150 {{ request()->routeIs('trash.*') ? 'bg-emerald-500/10 text-ok font-medium' : 'app-muted app-hover' }}">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 11v6M14 11v6"/></svg>
                    <span x-show="!sidebarCollapsed" class="truncate">Papelera</span>
                </a>

                <a href="{{ route('finances.index') }}" title="Finanzas (Coming soon)"
                   class="flex items-center justify-between gap-2 rounded-md px-2 py-1.5 transition duration-150 {{ request()->routeIs('finances.*') ? 'bg-emerald-500/10 text-ok font-medium' : 'app-muted app-hover' }}">
                    <span class="flex items-center gap-2.5 truncate">
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
                        <span x-show="!sidebarCollapsed" class="truncate">Finanzas</span>
                    </span>
                    <span x-show="!sidebarCollapsed" class="rounded-full border px-1.5 py-0.5 text-[9.5px] font-medium app-border app-subtle">Pronto</span>
                </a>
            </div>
        </nav>

        <!-- Footer User Popover -->
        <div class="relative border-t p-2 app-border">
            <button @click="userMenuOpen = !userMenuOpen"
                    class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left transition app-hover">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 font-mono text-[10px] font-semibold text-ok">
                    {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                </span>
                <div x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                    <div class="truncate text-[12px] font-medium leading-tight">{{ auth()->user()?->name }}</div>
                    <div class="truncate text-[10.5px] app-subtle">User · Ajustes</div>
                </div>
            </button>

            <div x-show="userMenuOpen" x-cloak @click.outside="userMenuOpen = false"
                 class="absolute bottom-14 left-2 right-2 z-50 rounded-lg p-1.5 text-[12px] shadow-xl app-surface min-w-[196px]">
                <a href="{{ route('master-template.index') }}" class="flex items-center gap-2 rounded px-2.5 py-1.5 app-hover">
                    <svg class="h-4 w-4 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg>
                    Plantilla Maestra
                </a>
                <button @click="toggleTheme()" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 text-left app-hover">
                    <svg class="h-4 w-4 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    <span x-text="theme === 'dark' ? 'Modo Exteriores (claro)' : 'Modo Interiores (oscuro)'"></span>
                </button>
                <a href="{{ route('exports.account.json') }}" class="flex items-center gap-2 rounded px-2.5 py-1.5 app-hover">
                    <svg class="h-4 w-4 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                    Exportar respaldo JSON
                </a>
                <button @click="shortcutsOpen = true; userMenuOpen = false" class="flex w-full items-center justify-between rounded px-2.5 py-1.5 text-left app-hover">
                    <span>Atajos de teclado</span>
                    <kbd class="rounded border px-1 font-mono text-[10px] app-border app-subtle">Shift+?</kbd>
                </button>
                <div class="my-1 border-t app-border"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded px-2.5 py-1.5 text-left text-crit app-hover">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex min-w-0 flex-1 flex-col">
        <!-- Top Bar (48px) -->
        <header class="no-print sticky top-0 z-30 flex h-12 items-center justify-between gap-3 border-b px-4 app-border" style="background-color: var(--bg);">
            <div class="flex min-w-0 flex-1 items-center gap-2">
                <button @click="mobileMenu = true" class="flex h-9 w-9 items-center justify-center rounded-md app-muted app-hover lg:hidden" aria-label="Menú">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <button @click="$dispatch('open-palette')"
                        class="flex h-8 w-full max-w-sm items-center justify-between gap-2 rounded-md border px-2.5 text-[12px] transition app-border app-surface app-subtle hover:border-zinc-500">
                    <span class="flex items-center gap-2 truncate">
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span>Buscar o ejecutar comando…</span>
                    </span>
                    <kbd class="hidden rounded border px-1 py-0.5 font-mono text-[10px] app-border sm:inline">Ctrl+K</kbd>
                </button>
            </div>

            <div class="relative flex items-center gap-2">
                <button @click="quickMenuOpen = !quickMenuOpen"
                        title="Acción rápida"
                        class="bg-brand flex h-8 w-8 items-center justify-center rounded-full transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                </button>
                <div x-show="quickMenuOpen" x-cloak @click.outside="quickMenuOpen = false"
                     class="absolute right-0 top-10 z-50 w-52 rounded-lg p-1.5 text-[12px] shadow-xl app-surface">
                    <a href="{{ route('dashboard', ['crear' => 1]) }}" class="flex items-center gap-2 rounded px-2.5 py-1.5 app-hover">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Nuevo proyecto
                    </a>
                    <a href="{{ route('master-template.index') }}" class="flex items-center gap-2 rounded px-2.5 py-1.5 app-hover">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span> Plantilla Maestra
                    </a>
                    <a href="{{ route('cad-standards.index') }}" class="flex items-center gap-2 rounded px-2.5 py-1.5 app-hover">
                        <span class="h-2 w-2 rounded-full bg-blue-500"></span> Estándares CAD
                    </a>
                    <a href="{{ route('logs.index') }}" class="flex items-center gap-2 rounded px-2.5 py-1.5 app-hover">
                        <span class="h-2 w-2 rounded-full bg-zinc-400"></span> Registro / Logs
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-4 sm:px-5">
            {{ $slot }}
        </main>
    </div>
</div>

<!-- Command Palette (Ctrl+K) -->
<div x-show="paletteOpen" x-cloak class="fixed inset-0 z-50 flex items-start justify-center bg-black/60 px-4 pt-20" @click.self="paletteOpen = false">
    <div class="w-full max-w-lg overflow-hidden rounded-xl shadow-2xl app-surface">
        <div class="flex items-center gap-2 border-b px-3 py-2.5 app-border">
            <svg class="h-4 w-4 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input x-ref="paletteInput" x-model="paletteQuery" type="text" placeholder="Ir a proyecto, vista o comando…"
                   class="w-full bg-transparent text-sm outline-none placeholder:text-zinc-500">
            <kbd class="rounded border px-1.5 py-0.5 font-mono text-[10px] app-border app-subtle">ESC</kbd>
        </div>
        <div class="max-h-80 overflow-y-auto p-1.5">
            @php
                $commands = [
                    ['label' => 'Inicio — Dashboard', 'url' => route('dashboard'), 'group' => 'Navegación'],
                    ['label' => 'Nuevo proyecto (clonar plantilla)', 'url' => route('dashboard', ['crear' => 1]), 'group' => 'Acciones'],
                    ['label' => 'Estándares CAD (True Color RGB)', 'url' => route('cad-standards.index'), 'group' => 'Utilidades'],
                    ['label' => 'Logs inmutables', 'url' => route('logs.index'), 'group' => 'Utilidades'],
                    ['label' => 'Papelera', 'url' => route('trash.index'), 'group' => 'Utilidades'],
                    ['label' => 'Plantilla Maestra (13 fases / 142 tareas)', 'url' => route('master-template.index'), 'group' => 'Configuración'],
                    ['label' => 'Finanzas (Soon)', 'url' => route('finances.index'), 'group' => 'Utilidades'],
                    ['label' => 'Exportar respaldo JSON completo', 'url' => route('exports.account.json'), 'group' => 'Respaldos'],
                ];
                foreach ($navProjects as $np) {
                    $commands[] = ['label' => $np->name, 'url' => route('projects.show', $np), 'group' => 'Proyectos'];
                }
            @endphp
            @foreach($commands as $cmd)
                <a href="{{ $cmd['url'] }}"
                   x-show="!paletteQuery || @js(mb_strtolower($cmd['label'].' '.$cmd['group'])).includes(paletteQuery.toLowerCase())"
                   class="flex items-center justify-between rounded-md px-3 py-2 text-[12.5px] transition app-hover">
                    <span>{{ $cmd['label'] }}</span>
                    <span class="font-mono text-[10.5px] app-subtle">{{ $cmd['group'] }}</span>
                </a>
            @endforeach
            <button type="button" @click="toggleTheme(); paletteOpen = false"
                    x-show="!paletteQuery || 'tema oscuro claro theme'.includes(paletteQuery.toLowerCase())"
                    class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-[12.5px] transition app-hover">
                <span>Alternar Exteriores / Interiores</span>
                <span class="font-mono text-[10.5px] app-subtle">Preferencia</span>
            </button>
        </div>
    </div>
</div>

<!-- Shortcuts Overlay (Shift+?) -->
<div x-show="shortcutsOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4" @click.self="shortcutsOpen = false">
    <div class="w-full max-w-md rounded-xl p-5 shadow-2xl app-surface">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-[13px] font-semibold">Atajos de teclado</h3>
            <button @click="shortcutsOpen = false" class="rounded px-2 py-0.5 font-mono text-[11px] app-muted app-hover">ESC</button>
        </div>
        <div class="space-y-1 text-[12px]">
            @foreach([
                ['Ctrl+K', 'Paleta de comandos'],
                ['/', 'Enfocar buscador'],
                ['J / K o ↑ / ↓', 'Mover selección entre tareas'],
                ['Espacio / X', 'Marcar / desmarcar tarea'],
                ['Shift + Espacio', 'Marcar toda la fase activa'],
                ['D / Enter', 'Abrir drawer (notas, comentarios, fotos)'],
                ['C', 'Abrir drawer en comentarios'],
                ['E', 'Editar título de tarea inline'],
                ['N', 'Nueva tarea (o proyecto en Inicio)'],
                ['[ / ]', 'Fase anterior / siguiente'],
                ['1 – 9', 'Salto rápido a fase'],
                ['F', 'Alternar filtro Todas / Pendientes / Completadas'],
                ['Ctrl+V', 'Pegar captura (WebP)'],
                ['Ctrl+Z', 'Deshacer última acción reversible'],
                ['Shift + ?', 'Mostrar / ocultar ayuda'],
            ] as [$k, $desc])
                <div class="flex items-center justify-between border-b py-1.5 last:border-0 app-border">
                    <span class="app-muted">{{ $desc }}</span>
                    <kbd class="rounded border px-1.5 py-0.5 font-mono text-[10px] app-border">{{ $k }}</kbd>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Toast Stack (bottom-right, extra margin above batch bar) -->
<div class="no-print fixed bottom-16 right-4 z-[60] flex flex-col gap-2 sm:bottom-5">
    <template x-for="toast in toasts" :key="toast.id">
        <div class="flex items-center gap-3 rounded-lg border px-3 py-2 text-[12px] shadow-lg app-surface transition duration-150"
             :class="toast.type === 'error' ? 'border-red-500/40 text-crit' : (toast.type === 'success' ? 'border-emerald-500/40 text-ok' : 'app-border')">
            <span x-text="toast.message"></span>
        </div>
    </template>
</div>

@livewireScripts
</body>
</html>
