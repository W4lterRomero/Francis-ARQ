<div class="mx-auto max-w-[1600px] space-y-4"
     x-data="{ projectMenu: false }"
     @keydown.window="
         const tag = ($event.target.tagName || '').toLowerCase();
         if (tag === 'input' || tag === 'textarea' || tag === 'select' || $event.target.isContentEditable) return;
         if ($event.key === 'n' || $event.key === 'N') { $event.preventDefault(); $wire.openCreate(); }
         if ($event.key === 'p' || $event.key === 'P') { $event.preventDefault(); projectMenu = !projectMenu; }
         if ($event.key === '/') { $event.preventDefault(); $refs.dashSearch?.focus(); }
     ">

    <!-- Header with Live Project Dropdown Switcher -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative flex flex-wrap items-center gap-2.5 min-w-0">
            @if($selectedProject)
                <button @click="projectMenu = !projectMenu"
                        class="flex max-w-full items-center gap-2.5 rounded-lg border px-3.5 py-2 text-left transition app-surface app-card-hover">
                    <div class="min-w-0">
                        <div class="font-mono text-[9.5px] uppercase tracking-[0.16em] app-subtle">Proyecto activo (P)</div>
                        <div class="truncate text-[17px] font-semibold leading-tight tracking-tight">{{ $selectedProject->name }}</div>
                    </div>
                    <svg class="h-4 w-4 shrink-0 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                </button>

                <div x-show="projectMenu" x-cloak @click.outside="projectMenu = false"
                     class="absolute left-0 top-16 z-40 w-80 rounded-xl p-1.5 shadow-2xl app-surface">
                    <div class="px-2.5 py-1.5 font-mono text-[10px] uppercase tracking-wider app-subtle">Cambiar proyecto</div>
                    <div class="max-h-64 overflow-y-auto space-y-0.5">
                        @foreach($allProjects as $ap)
                            @php
                                $apPct = $ap->tasks_count > 0 ? round(($ap->completed_tasks_count / $ap->tasks_count) * 100) : 0;
                            @endphp
                            <button type="button"
                                    wire:click="selectProject({{ $ap->id }})"
                                    @click="projectMenu = false"
                                    class="flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-2 text-left text-[12.5px] transition app-hover {{ $selectedProject->id === $ap->id ? 'bg-emerald-500/10 text-ok font-medium' : '' }}">
                                <span class="truncate">{{ $ap->name }}</span>
                                <span class="font-mono text-[11px] tabular-nums shrink-0 {{ $apPct > 0 ? 'text-ok' : 'app-subtle' }}">{{ $apPct }}%</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-1 border-t pt-1 app-border">
                        <button type="button" wire:click="openCreate" @click="projectMenu = false"
                                class="flex w-full items-center gap-1.5 rounded-md px-2.5 py-1.5 text-[12px] font-medium text-brand app-hover">
                            + Nuevo proyecto
                        </button>
                    </div>
                </div>
            @else
                <div>
                    <h1 class="text-[20px] font-semibold tracking-tight">Inicio</h1>
                    <p class="text-[12.5px] app-muted">Crea tu primer proyecto para ver métricas, datos y fases.</p>
                </div>
            @endif
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if($selectedProject)
                <a href="{{ route('projects.show', $selectedProject) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-md border px-3 text-[12px] font-medium transition app-surface app-card-hover">
                    Abrir checklist
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                </a>
            @endif
            <button wire:click="openCreate"
                    class="bg-brand inline-flex h-9 items-center gap-1.5 rounded-md px-3.5 text-[12px] font-medium tracking-wide transition">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Nuevo proyecto
            </button>
        </div>
    </div>

    @if($selectedProject)
        <!-- Live KPIs scoped to Selected Project -->
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-lg px-4 py-3.5 app-surface">
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-medium app-subtle">Avance del proyecto</span>
                    <span class="font-mono text-[12px] font-semibold tabular-nums {{ $selPct > 0 ? 'text-ok' : 'app-subtle' }}">{{ $selPct }}%</span>
                </div>
                <div class="mt-2.5 text-[28px] font-semibold leading-none tracking-tight tabular-nums {{ $selPct > 0 ? 'text-ok' : '' }}">{{ $selPct }}%</div>
                <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bar-track">
                    <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: {{ min(100, $selPct) }}%"></div>
                </div>
            </div>

            <div class="rounded-lg px-4 py-3.5 app-surface">
                <div class="text-[11.5px] font-medium app-subtle">Tareas completadas</div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-[28px] font-semibold leading-none tracking-tight text-ok tabular-nums">{{ $selDone }}</span>
                    <span class="font-mono text-[12px] tabular-nums app-subtle">/ {{ $selTotal }}</span>
                </div>
                <div class="mt-2 text-[11px] app-subtle">{{ max(0, $selTotal - $selDone) }} pendientes</div>
            </div>

            <div class="rounded-lg px-4 py-3.5 app-surface">
                <div class="text-[11.5px] font-medium app-subtle">Pendientes críticos</div>
                <div class="mt-2 text-[28px] font-semibold leading-none tracking-tight tabular-nums {{ $selCritical > 0 ? 'text-crit' : 'text-ok' }}">{{ $selCritical }}</div>
                <div class="mt-2 text-[11px] app-subtle">{{ $selCritical > 0 ? 'requieren atención' : 'sin bloqueos' }}</div>
            </div>

            <div class="rounded-lg px-4 py-3.5 app-surface">
                <div class="text-[11.5px] font-medium app-subtle">Entrega</div>
                <div class="mt-2 font-mono text-[20px] font-semibold leading-tight tabular-nums">
                    {{ $selectedProject->due_date?->format('d/m/Y') ?: 'Sin fecha' }}
                </div>
                <div class="mt-2 text-[11px] app-subtle">
                    {{ \App\Models\Project::STATUSES[$selectedProject->status] ?? $selectedProject->status }} · {{ $selectedPhases->count() }} fases
                </div>
            </div>
        </div>

        <!-- Bento Row: Editable Datos importantes + Activity Feed -->
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
            <!-- Inline Editable Datos importantes -->
            <div class="rounded-lg p-4 app-surface xl:col-span-8">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[13.5px] font-semibold tracking-tight">Datos importantes</h2>
                        <p class="text-[11.5px] app-subtle">Edita cualquier campo aquí mismo; se guarda automáticamente.</p>
                    </div>
                    <div class="flex items-center gap-1.5 text-[11.5px]">
                        <button wire:click="saveCustomFieldsAsDefault" class="whitespace-nowrap rounded border px-2 py-1 app-border app-muted app-hover">Guardar esquema</button>
                        <button wire:click="$toggle('showAddCustomField')" class="bg-brand-soft whitespace-nowrap rounded px-2.5 py-1 font-medium transition">+ Agregar campo</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-x-5 gap-y-3 text-[13px] sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="block text-[11px] app-subtle">Nombre del proyecto</label>
                        <input type="text" value="{{ $selectedProject->name }}"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'name', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1 font-medium">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Cliente</label>
                        <input type="text" value="{{ $selectedProject->client_name }}" placeholder="Escribir cliente…"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'client_name', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Ubicación</label>
                        <input type="text" value="{{ $selectedProject->location }}" placeholder="Escribir ubicación…"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'location', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Escala base</label>
                        <input type="text" value="{{ $selectedProject->base_scale }}" placeholder="1:50"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'base_scale', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1 font-mono text-[12px] tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Fecha de entrega</label>
                        <input type="date" value="{{ $selectedProject->due_date?->format('Y-m-d') }}"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'due_date', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1 font-mono text-[12px] tabular-nums">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Responsable</label>
                        <input type="text" value="{{ $selectedProject->responsible }}" placeholder="—"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'responsible', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Revisión</label>
                        <input type="text" value="{{ $selectedProject->revision }}" placeholder="Rev. 0"
                               wire:change="updateProjectField({{ $selectedProject->id }}, 'revision', $event.target.value)"
                               class="inline-kv-input mt-0.5 w-full bg-transparent py-1 font-mono text-[12px]">
                    </div>
                    <div>
                        <label class="block text-[11px] app-subtle">Estado</label>
                        <select wire:change="updateProjectField({{ $selectedProject->id }}, 'status', $event.target.value)"
                                class="select-clean inline-kv-input mt-0.5 w-full cursor-pointer bg-transparent py-1 text-[12.5px] outline-none">
                            @foreach(\App\Models\Project::STATUSES as $sk => $sl)
                                <option value="{{ $sk }}" @selected($selectedProject->status === $sk)>{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>

                    @foreach($selectedProject->custom_fields ?? [] as $cf)
                        <div wire:key="dash-cf-{{ $selectedProject->id }}-{{ $cf['id'] ?? $loop->index }}" class="group">
                            <div class="flex items-center justify-between">
                                <label class="block truncate text-[11px] app-subtle">{{ $cf['label'] ?? 'Campo' }}</label>
                                <button type="button" wire:click="removeCustomField('{{ $cf['id'] }}')" class="hidden text-[11px] text-crit group-hover:inline">×</button>
                            </div>
                            <input type="{{ ($cf['type'] ?? 'texto') === 'numero' ? 'number' : (($cf['type'] ?? 'texto') === 'fecha' ? 'date' : 'text') }}"
                                   value="{{ $cf['value'] ?? '' }}"
                                   placeholder="—"
                                   wire:change="updateCustomFieldValue('{{ $cf['id'] }}', $event.target.value)"
                                   class="inline-kv-input mt-0.5 w-full bg-transparent py-1">
                        </div>
                    @endforeach
                </div>

                @if($showAddCustomField)
                    <form wire:submit="addCustomField" class="mt-3 flex flex-wrap items-center gap-2 border-t pt-3 text-[12px] app-border">
                        <input wire:model="newCfLabel" type="text" placeholder="Nombre del campo (ej. Área m²)" required
                               class="h-8 flex-1 min-w-[160px] rounded-md border bg-transparent px-2.5 outline-none focus:border-emerald-500 app-border">
                        <select wire:model="newCfType" class="select-clean h-8 rounded-md border bg-transparent px-2.5 outline-none app-border">
                            <option value="texto">Texto</option>
                            <option value="numero">Número</option>
                            <option value="fecha">Fecha</option>
                            <option value="enlace">Enlace</option>
                        </select>
                        <button type="submit" class="bg-brand h-8 rounded-md px-3 font-medium">Agregar</button>
                    </form>
                @endif
            </div>

            <!-- Selected Project Activity Feed -->
            <div class="rounded-lg p-4 app-surface xl:col-span-4">
                <div class="mb-2.5 flex items-center justify-between">
                    <h2 class="text-[13.5px] font-semibold tracking-tight">Actividad reciente</h2>
                    <a href="{{ route('logs.index', ['projectId' => $selectedProject->id]) }}" class="text-[11.5px] font-medium text-brand hover:underline">Ver logs</a>
                </div>
                <div class="divide-y app-border">
                    @forelse($selectedLogs as $log)
                        @php
                            $stateHint = ($log->action === 'toggled' && is_array($log->new_values) && array_key_exists('is_completed', $log->new_values))
                                ? ($log->new_values['is_completed'] ? 'Completada' : 'Pendiente')
                                : null;
                        @endphp
                        <div class="flex items-start gap-2.5 py-2 text-[12px]">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full {{ $log->action === 'trashed' ? 'bg-red-500' : 'bg-emerald-500' }}"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="truncate font-medium">{{ $log->subject_label }}</span>
                                    @if($stateHint)
                                        <span class="rounded px-1.5 font-mono text-[10px] {{ $stateHint === 'Completada' ? 'bg-emerald-500/15 text-ok' : 'bg-zinc-500/15 app-muted' }}">{{ $stateHint }}</span>
                                    @else
                                        <span class="text-[11px] app-subtle">· {{ $log->actionLabel() }}</span>
                                    @endif
                                </div>
                                <div class="mt-0.5 font-mono text-[10px] tabular-nums app-subtle">{{ $log->created_at?->diffForHumans() }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-[12px] app-subtle">Sin cambios registrados todavía.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Phases Grid of Selected Project -->
        <div class="rounded-lg p-4 app-surface">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="text-[13.5px] font-semibold tracking-tight">Fases del proyecto ({{ $selectedPhases->count() }})</h2>
                <a href="{{ route('projects.show', $selectedProject) }}" class="text-[12px] font-medium text-brand hover:underline">Abrir workspace completo →</a>
            </div>

            @if($selectedPhases->count() > 0)
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach($selectedPhases as $phase)
                        @php
                            $pt = $phase->tasks_count;
                            $pd = $phase->completed_tasks_count;
                            $pp = $pt > 0 ? round(($pd / $pt) * 100) : 0;
                        @endphp
                        <a href="{{ route('projects.show', ['project' => $selectedProject->id, 'activePhaseId' => $phase->id]) }}"
                           class="app-card-hover block rounded-lg border p-3 transition app-border" style="background-color: var(--bg);">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate font-mono text-[11px] font-semibold">{{ $phase->code }}</span>
                                <span class="font-mono text-[11px] tabular-nums {{ $pp === 100 && $pt > 0 ? 'text-ok font-semibold' : 'app-subtle' }}">{{ $pd }}/{{ $pt }}</span>
                            </div>
                            <div class="mt-0.5 truncate text-[12px] app-muted">{{ $phase->name }}</div>
                            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bar-track">
                                <div class="h-full rounded-full bg-emerald-500 transition-all duration-200" style="width: {{ $pp }}%"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="rounded-lg border border-dashed py-10 text-center app-border">
                    <div class="text-[13.5px] font-medium">Este proyecto aún no tiene fases</div>
                    <p class="mt-1 text-[12px] app-muted">Carga las 13 especialidades y 142 tareas de la Plantilla Maestra en un clic.</p>
                    <button type="button" wire:click="loadPhasesIntoSelected"
                            class="bg-brand mt-3 rounded-md px-4 py-2 text-[12px] font-medium transition">
                        Cargar 13 fases y 142 tareas
                    </button>
                </div>
            @endif
        </div>

        <!-- Secondary Collapsible All Projects Overview -->
        <div class="rounded-lg app-surface">
            <button type="button" wire:click="$toggle('showAllProjects')"
                    class="flex w-full items-center justify-between px-4 py-3 text-left text-[13px] font-semibold">
                <span>Todos los proyectos ({{ $allProjects->count() }})</span>
                <span class="font-mono text-[11px] font-normal app-subtle">{{ $showAllProjects ? 'Ocultar' : 'Mostrar' }}</span>
            </button>

            @if($showAllProjects)
                <div class="space-y-3 border-t p-4 app-border">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-nowrap items-center gap-0.5 overflow-x-auto text-[12px]">
                            @foreach(['todos' => 'Todos', 'en_progreso' => 'En progreso', 'en_revision' => 'En revisión', 'completado' => 'Completados', 'archivado' => 'Archivados'] as $key => $label)
                                <button wire:click="$set('statusFilter', '{{ $key }}')"
                                        class="whitespace-nowrap rounded px-2.5 py-1 transition {{ $statusFilter === $key ? 'bg-emerald-500/15 text-ok font-medium' : 'app-muted app-hover' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                        <input x-ref="dashSearch" wire:model.live.debounce.250ms="search" type="text" placeholder="Buscar proyecto… (/)"
                               class="h-8 w-full rounded-md border bg-transparent px-2.5 text-[12px] outline-none focus:border-emerald-500 app-border sm:w-56">
                    </div>

                    <div class="grid grid-cols-1 gap-2 md:grid-cols-2 xl:grid-cols-3">
                        @foreach($projects as $p)
                            @php
                                $pct = $p->tasks_count > 0 ? round(($p->completed_tasks_count / $p->tasks_count) * 100, 1) : 0;
                            @endphp
                            <div class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5 transition app-border {{ $selectedProject->id === $p->id ? 'bg-emerald-500/5 border-emerald-500/40' : 'app-hover' }}">
                                <button type="button" wire:click="selectProject({{ $p->id }})" class="min-w-0 flex-1 text-left">
                                    <div class="truncate text-[13px] font-medium">{{ $p->name }}</div>
                                    <div class="truncate text-[11px] app-subtle">{{ $p->client_name ?: 'Sin cliente' }} · {{ $pct }}%</div>
                                </button>
                                <div class="flex shrink-0 items-center gap-0.5">
                                    <button wire:click="duplicateProject({{ $p->id }})" title="Duplicar" class="rounded p-1.5 app-subtle app-hover hover:text-ok">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                                    </button>
                                    <button wire:click="archiveProject({{ $p->id }})" title="Archivar" class="rounded p-1.5 app-subtle app-hover">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8M10 12h4"/></svg>
                                    </button>
                                    <button wire:click="trashProject({{ $p->id }})" wire:confirm="¿Enviar a papelera?" title="Papelera" class="rounded p-1.5 app-subtle app-hover hover:text-crit">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @else
        <!-- Empty State: No projects yet -->
        <div class="rounded-xl border border-dashed py-16 text-center app-surface app-border">
            <h2 class="text-[16px] font-semibold">Aún no tienes proyectos</h2>
            <p class="mx-auto mt-1 max-w-md text-[13px] app-muted">
                Crea tu primer proyecto y se cargarán automáticamente las <strong>13 especialidades, 142 tareas y campos base</strong>.
            </p>
            <button wire:click="openCreate" class="bg-brand mt-5 rounded-md px-4 py-2 text-[13px] font-medium transition">
                + Crear primer proyecto
            </button>
        </div>
    @endif

    <!-- Create Project Modal -->
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4" @click.self="$wire.set('showCreateModal', false)">
            <div class="w-full max-w-md rounded-xl p-5 shadow-2xl app-surface">
                <h3 class="text-[15px] font-semibold">Nuevo proyecto</h3>
                <p class="mt-0.5 text-[12px] app-muted">Incluye automáticamente las 13 fases, 142 tareas y campos importantes.</p>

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
                        <button type="submit" class="bg-brand rounded-md px-3.5 py-1.5 font-medium">Crear proyecto</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
