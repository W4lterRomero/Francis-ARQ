<div class="mx-auto max-w-[1600px] space-y-4"
     @keydown.window="
         const tag = ($event.target.tagName || '').toLowerCase();
         if (tag === 'input' || tag === 'textarea' || tag === 'select' || $event.target.isContentEditable) return;
         if ($event.key === 'n' || $event.key === 'N') { $event.preventDefault(); $wire.openCreate(); }
         if ($event.key === '/') { $event.preventDefault(); $refs.dashSearch?.focus(); }
     ">
    <!-- Title Row -->
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-[20px] font-semibold tracking-tight">Inicio</h1>
            <p class="text-[12.5px] app-muted">Resumen ejecutivo de proyectos, especialidades y entregas.</p>
        </div>
        <button wire:click="openCreate"
                class="bg-brand inline-flex h-8 shrink-0 items-center justify-center gap-1.5 rounded-md px-3.5 text-[12px] font-medium tracking-wide transition">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
            <span class="hidden sm:inline">Nuevo proyecto</span>
            <span class="sm:hidden">Nuevo</span>
        </button>
    </div>

    <!-- Compact 4-KPI Row -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="app-card-hover rounded-lg px-4 py-3.5 app-surface">
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-medium app-subtle">Proyectos activos</span>
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-[28px] font-semibold leading-none tracking-tight tabular-nums">{{ $activeCount }}</span>
                <span class="text-[11px] app-subtle">en cartera</span>
            </div>
        </div>

        <div class="app-card-hover rounded-lg px-4 py-3.5 app-surface">
            <div class="text-[11.5px] font-medium app-subtle">Tareas completadas</div>
            <div class="mt-2 flex items-baseline gap-1.5">
                <span class="text-[28px] font-semibold leading-none tracking-tight text-ok tabular-nums">{{ $completedTasks }}</span>
                <span class="font-mono text-[12px] app-subtle tabular-nums">/ {{ $totalTasks }}</span>
            </div>
        </div>

        <div class="app-card-hover rounded-lg px-4 py-3.5 app-surface">
            <div class="text-[11.5px] font-medium app-subtle">Pendientes críticos</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-[28px] font-semibold leading-none tracking-tight tabular-nums {{ $criticalPending > 0 ? 'text-crit' : 'text-ok' }}">{{ $criticalPending }}</span>
                <span class="text-[11px] app-subtle">{{ $criticalPending > 0 ? 'requieren atención' : 'sin bloqueos' }}</span>
            </div>
        </div>

        <div class="app-card-hover rounded-lg px-4 py-3.5 app-surface">
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-medium app-subtle">Avance global</span>
                <span class="font-mono text-[12px] font-semibold tabular-nums {{ $globalPct > 0 ? 'text-ok' : 'app-subtle' }}">{{ $globalPct }}%</span>
            </div>
            <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bar-track">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                     style="width: {{ min(100, $globalPct) }}%"></div>
            </div>
        </div>
    </div>

    <!-- Filters (single-row scroll on mobile) & Search -->
    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-nowrap items-center gap-0.5 overflow-x-auto rounded-md p-0.5 app-surface">
            @foreach([
                'todos' => 'Todos',
                'en_progreso' => 'En progreso',
                'en_revision' => 'En revisión',
                'completado' => 'Completados',
                'archivado' => 'Archivados',
            ] as $key => $label)
                <button wire:click="$set('statusFilter', '{{ $key }}')"
                        class="whitespace-nowrap rounded px-2.5 py-1 text-[12px] transition duration-150 {{ $statusFilter === $key ? 'bg-emerald-500/15 text-ok font-medium' : 'app-muted app-hover' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <input x-ref="dashSearch" wire:model.live.debounce.250ms="search" type="text" placeholder="Filtrar proyectos… (/)"
               class="h-8 w-full rounded-md border bg-transparent px-2.5 text-[12px] outline-none focus:border-emerald-500 app-border sm:w-64">
    </div>

    <!-- Main Content: Mobile Cards + Desktop Sheet Table + Activity Feed -->
    <div class="grid grid-cols-1 gap-4 2xl:grid-cols-12">
        <div class="2xl:col-span-9 space-y-2.5">
            <!-- Mobile Cards (<md): Zero horizontal overflow -->
            <div class="space-y-2.5 md:hidden">
                @forelse($projects as $project)
                    @php
                        $total = $project->tasks_count;
                        $done = $project->completed_tasks_count;
                        $pct = $total > 0 ? round(($done / $total) * 100, 1) : 0;
                        $lagging = $project->phases->sortBy(fn ($ph) => $ph->tasks_count > 0 ? $ph->completed_tasks_count / $ph->tasks_count : 1)->first();
                        $statusBadge = match($project->status) {
                            'en_revision' => 'text-warn border-amber-500/30 bg-amber-500/10',
                            'archivado' => 'app-subtle border-zinc-600/30',
                            default => 'text-ok border-emerald-500/25 bg-emerald-500/10',
                        };
                    @endphp
                    <a href="{{ route('projects.show', $project) }}" wire:key="m-proj-{{ $project->id }}"
                       class="block rounded-lg p-3.5 transition app-surface app-card-hover">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate text-[14px] font-semibold">{{ $project->name }}</div>
                                <div class="mt-0.5 truncate text-[12px] app-muted">{{ $project->client_name ?: 'Sin cliente' }} · <span class="font-mono text-[11px]">{{ $project->base_scale ?: '1:50' }}</span></div>
                            </div>
                            <span class="shrink-0 whitespace-nowrap rounded-full border px-2 py-0.5 text-[10.5px] font-medium {{ $statusBadge }}">
                                {{ \App\Models\Project::STATUSES[$project->status] ?? $project->status }}
                            </span>
                        </div>
                        <div class="mt-3">
                            <div class="mb-1 flex items-center justify-between text-[11px]">
                                <span class="app-subtle">
                                    @if($lagging && $lagging->tasks_count > 0 && $lagging->completed_tasks_count < $lagging->tasks_count)
                                        Atrasada: <span class="font-mono app-text">{{ $lagging->code }}</span> ({{ $lagging->completed_tasks_count }}/{{ $lagging->tasks_count }})
                                    @else
                                        <span class="text-ok">Al día</span>
                                    @endif
                                </span>
                                <span class="font-mono font-semibold tabular-nums {{ $pct > 0 ? 'text-ok' : 'app-subtle' }}">{{ $pct }}%</span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bar-track">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="rounded-lg border border-dashed p-8 text-center app-border">
                        <div class="text-[13px] font-medium">Sin proyectos aquí</div>
                        <button wire:click="openCreate" class="mt-3 rounded-md bg-emerald-500 px-3 py-1.5 text-[12px] font-semibold text-zinc-950">+ Nuevo proyecto</button>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Sheet/Grid Table (>=md): Spacious proportions at 1280px -->
            <div class="hidden overflow-x-auto rounded-lg app-surface md:block">
                <table class="w-full border-collapse text-left text-[13px]">
                    <thead>
                        <tr class="border-b text-[10.5px] font-medium uppercase tracking-wider app-border app-subtle">
                            <th class="px-4 py-2.5 font-medium">Proyecto</th>
                            <th class="px-2.5 py-2.5 font-medium min-w-[175px]">Cliente</th>
                            <th class="px-2 py-2.5 font-medium w-[108px]">Entrega</th>
                            <th class="px-2 py-2.5 font-medium w-[124px]">Estado</th>
                            <th class="px-2 py-2.5 font-medium w-[104px]">Atrasada</th>
                            <th class="px-2.5 py-2.5 font-medium w-[136px]">Progreso</th>
                            <th class="px-3 py-2.5 text-right font-medium w-[84px]">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y app-border">
                        @forelse($projects as $project)
                            @php
                                $total = $project->tasks_count;
                                $done = $project->completed_tasks_count;
                                $pct = $total > 0 ? round(($done / $total) * 100, 1) : 0;
                                $lagging = $project->phases->sortBy(fn ($ph) => $ph->tasks_count > 0 ? $ph->completed_tasks_count / $ph->tasks_count : 1)->first();
                                $statusClass = match($project->status) {
                                    'en_revision' => 'text-warn border-amber-500/30 bg-amber-500/10',
                                    'archivado' => 'app-subtle border-zinc-600/30',
                                    default => 'text-ok border-emerald-500/25 bg-emerald-500/10',
                                };
                            @endphp
                            <tr wire:key="dash-project-{{ $project->id }}" class="h-[52px] transition duration-150 app-hover">
                                <td class="px-4 py-1.5">
                                    <a href="{{ route('projects.show', $project) }}" class="block max-w-[215px] truncate font-medium hover:text-ok" title="{{ $project->name }}">
                                        {{ $project->name }}
                                    </a>
                                    <div class="mt-0.5 font-mono text-[10px] tabular-nums app-subtle">Escala {{ $project->base_scale ?: '1:50' }}</div>
                                </td>
                                <td class="px-2.5 py-1.5">
                                    <input type="text" value="{{ $project->client_name }}" placeholder="—"
                                           wire:change="updateProjectField({{ $project->id }}, 'client_name', $event.target.value)"
                                           class="inline-edit-cell w-full min-w-[165px] rounded bg-transparent px-1.5 py-1 text-[12.5px] app-muted">
                                </td>
                                <td class="px-2 py-1.5">
                                    <input type="date" value="{{ $project->due_date?->format('Y-m-d') }}"
                                           wire:change="updateProjectField({{ $project->id }}, 'due_date', $event.target.value)"
                                           class="inline-edit-cell w-[104px] rounded bg-transparent px-1 py-1 font-mono text-[11px] tabular-nums app-muted">
                                </td>
                                <td class="px-2 py-1.5">
                                    <select wire:change="updateProjectField({{ $project->id }}, 'status', $event.target.value)"
                                            class="select-clean cursor-pointer whitespace-nowrap rounded-full border py-1 pl-2.5 text-[11px] font-medium outline-none {{ $statusClass }}">
                                        @foreach(\App\Models\Project::STATUSES as $sk => $sl)
                                            <option value="{{ $sk }}" @selected($project->status === $sk) class="bg-zinc-900 text-zinc-100">{{ $sl }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-2 py-1.5 text-[12px]">
                                    @if($lagging && $lagging->tasks_count > 0 && $lagging->completed_tasks_count < $lagging->tasks_count)
                                        <div class="truncate font-mono text-[11px] app-text">{{ $lagging->code }}</div>
                                        <div class="font-mono text-[10px] tabular-nums app-subtle">{{ $lagging->completed_tasks_count }}/{{ $lagging->tasks_count }}</div>
                                    @else
                                        <span class="text-[11.5px] text-ok">Al día</span>
                                    @endif
                                </td>
                                <td class="px-2.5 py-1.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-1.5 w-16 shrink-0 overflow-hidden rounded-full bar-track">
                                            <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: {{ min(100, $pct) }}%"></div>
                                        </div>
                                        <span class="w-11 text-right font-mono text-[11.5px] font-semibold tabular-nums {{ $pct > 0 ? 'text-ok' : 'app-subtle' }}">{{ $pct }}%</span>
                                    </div>
                                </td>
                                <td class="px-3 py-1.5">
                                    <div class="flex items-center justify-end gap-0.5">
                                        <button wire:click="duplicateProject({{ $project->id }})" title="Duplicar" class="rounded p-1.5 app-subtle app-hover hover:text-ok">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                        </button>
                                        <button wire:click="archiveProject({{ $project->id }})" title="Archivar / Reactivar" class="rounded p-1.5 app-subtle app-hover">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8M10 12h4"/></svg>
                                        </button>
                                        <button wire:click="trashProject({{ $project->id }})" wire:confirm="¿Enviar a papelera? El historial de logs se conserva." title="Papelera" class="rounded p-1.5 app-subtle hover:text-crit app-hover">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center">
                                    <svg class="mx-auto mb-2 h-6 w-6 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-6l-2-2H5a2 2 0 0 0-2 2Z"/></svg>
                                    <div class="text-[13px] font-medium">No hay proyectos en esta vista</div>
                                    <p class="mt-0.5 text-[12px] app-subtle">Clona la Plantilla Maestra (13 fases / 142 tareas) en un clic.</p>
                                    <button wire:click="openCreate" class="mt-3 rounded-md bg-emerald-500 px-3 py-1.5 text-[12px] font-semibold text-zinc-950 hover:bg-emerald-400">
                                        + Nuevo proyecto
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Activity Feed (rich context instead of generic "Estado check · Textos") -->
        <div class="h-fit rounded-lg p-3.5 app-surface 2xl:col-span-3">
            <div class="mb-2.5 flex items-center justify-between">
                <h2 class="text-[13px] font-semibold tracking-tight">Actividad reciente</h2>
                <a href="{{ route('logs.index') }}" class="text-[11.5px] font-medium text-ok hover:underline">Ver todo</a>
            </div>
            <div class="divide-y app-border">
                @forelse($recentLogs as $log)
                    @php
                        $dot = match($log->action) {
                            'reverted' => 'bg-amber-500',
                            'trashed', 'force_deleted', 'comment_trashed', 'attachment_trashed' => 'bg-red-500',
                            default => 'bg-emerald-500',
                        };
                        $stateHint = null;
                        if ($log->action === 'toggled' && is_array($log->new_values) && array_key_exists('is_completed', $log->new_values)) {
                            $stateHint = $log->new_values['is_completed'] ? 'Completada' : 'Pendiente';
                        }
                    @endphp
                    <div class="flex items-start gap-2.5 py-2.5 text-[12px]">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full {{ $dot }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-1.5">
                                <span class="font-medium">{{ $log->subject_label }}</span>
                                @if($stateHint)
                                    <span class="rounded px-1.5 py-0 font-mono text-[10px] {{ $stateHint === 'Completada' ? 'bg-emerald-500/15 text-ok' : 'bg-zinc-500/15 app-muted' }}">{{ $stateHint }}</span>
                                @else
                                    <span class="app-subtle">· {{ $log->actionLabel() }}</span>
                                @endif
                            </div>
                            <div class="mt-0.5 truncate font-mono text-[10.5px] tabular-nums app-subtle">
                                {{ $log->created_at?->diffForHumans() }}@if($log->project) · {{ $log->project->name }}@endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-[12px] app-subtle">Sin actividad registrada aún.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Create Project Modal -->
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 px-4" @click.self="$wire.set('showCreateModal', false)">
            <div class="w-full max-w-md rounded-xl p-5 shadow-2xl app-surface">
                <h3 class="text-[15px] font-semibold">Nuevo proyecto</h3>
                <p class="mt-0.5 text-[12px] app-muted">Clona las 13 fases y 142 tareas de la Plantilla Maestra.</p>

                <form wire:submit="createProject" class="mt-4 space-y-3 text-[12px]">
                    <div>
                        <label class="mb-1 block font-medium app-muted">Nombre del proyecto *</label>
                        <input wire:model="newName" type="text" required autofocus placeholder="Ej. Residencia Valle Verde"
                               class="w-full rounded-md border bg-transparent px-3 py-2 text-[13px] outline-none focus:border-emerald-500 app-border">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-medium app-muted">Cliente</label>
                            <input wire:model="newClient" type="text" class="w-full rounded-md border bg-transparent px-3 py-1.5 outline-none focus:border-emerald-500 app-border">
                        </div>
                        <div>
                            <label class="mb-1 block font-medium app-muted">Ubicación</label>
                            <input wire:model="newLocation" type="text" class="w-full rounded-md border bg-transparent px-3 py-1.5 outline-none focus:border-emerald-500 app-border">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block font-medium app-muted">Escala base</label>
                            <input wire:model="newBaseScale" type="text" class="w-full rounded-md border bg-transparent px-3 py-1.5 font-mono tabular-nums outline-none focus:border-emerald-500 app-border">
                        </div>
                        <div>
                            <label class="mb-1 block font-medium app-muted">Entrega</label>
                            <input wire:model="newDueDate" type="date" class="w-full rounded-md border bg-transparent px-3 py-1.5 font-mono tabular-nums outline-none focus:border-emerald-500 app-border">
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="rounded-md border px-3 py-1.5 app-border app-muted app-hover">Cancelar</button>
                        <button type="submit" class="rounded-md bg-emerald-500 px-3.5 py-1.5 font-semibold text-zinc-950 hover:bg-emerald-400">Crear proyecto</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
