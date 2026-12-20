<div class="mx-auto max-w-7xl space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-[19px] font-semibold tracking-tight">Registro / Logs</h1>
            <p class="text-[12.5px] app-muted">Historial global inmutable (append-only). Ninguna edición ni borrado elimina entradas.</p>
        </div>
        <div class="flex items-center gap-2 text-[12px]">
            <a href="{{ route('exports.logs', array_filter(['format' => 'csv', 'project_id' => $projectId, 'action' => $actionFilter, 'search' => $search])) }}"
               class="rounded-md border px-3 py-1.5 app-border app-hover">Exportar CSV</a>
            <a href="{{ route('exports.logs', array_filter(['format' => 'json', 'project_id' => $projectId, 'action' => $actionFilter, 'search' => $search])) }}"
               class="rounded-md border px-3 py-1.5 app-border app-hover">Exportar JSON</a>
        </div>
    </div>

    <!-- Filters -->
    <div class="rounded-lg p-3 app-surface space-y-2">
        <div class="grid grid-cols-1 gap-2 text-[12px] sm:grid-cols-2 lg:grid-cols-5">
            <input wire:model.live.debounce.250ms="search" type="text" placeholder="Buscar elemento…"
                   class="h-8 rounded-md border bg-transparent px-2.5 outline-none focus:border-emerald-500 app-border">
            <select wire:model.live="projectId" class="h-8 rounded-md border bg-transparent px-2.5 outline-none app-border">
                <option value="" class="bg-zinc-900">Todos los proyectos</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" class="bg-zinc-900">{{ $p->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="actionFilter" class="h-8 rounded-md border bg-transparent px-2.5 outline-none app-border">
                <option value="" class="bg-zinc-900">Todas las acciones</option>
                @foreach($actionsList as $actKey => $actLabel)
                    <option value="{{ $actKey }}" class="bg-zinc-900">{{ $actLabel }}</option>
                @endforeach
            </select>
            <input wire:model.live="dateFrom" type="date" aria-label="Desde" class="h-8 rounded-md border bg-transparent px-2.5 font-mono outline-none app-border">
            <input wire:model.live="dateTo" type="date" aria-label="Hasta" class="h-8 rounded-md border bg-transparent px-2.5 font-mono outline-none app-border">
        </div>
        @if($hasFilters)
            <div class="flex justify-end">
                <button wire:click="clearFilters" class="text-[11.5px] font-medium text-ok hover:underline">Limpiar filtros</button>
            </div>
        @endif
    </div>

    @php
        $statusMap = \App\Models\Project::STATUSES;
        $entityMap = [
            'Project' => 'Proyecto',
            'ProjectPhase' => 'Fase',
            'ProjectTask' => 'Tarea',
            'Comment' => 'Comentario',
            'Attachment' => 'Adjunto',
            'CadColorStandard' => 'Estándar CAD',
            'PhaseTemplate' => 'Plantilla fase',
            'TaskTemplate' => 'Plantilla tarea',
        ];
        $formatValue = function ($val) use ($statusMap) {
            if (is_bool($val)) return $val ? 'Completada' : 'Pendiente';
            if (is_null($val) || $val === '') return 'vacío';
            if (is_array($val)) return isset($val['items']) ? count($val['items']).' tareas' : json_encode($val, JSON_UNESCAPED_UNICODE);
            if (is_string($val) && isset($statusMap[$val])) return $statusMap[$val];
            return (string) $val;
        };
        $fieldNames = [
            'is_completed' => 'Estado',
            'name' => 'Nombre',
            'title' => 'Título',
            'status' => 'Estado',
            'client_name' => 'Cliente',
            'location' => 'Ubicación',
            'base_scale' => 'Escala',
            'due_date' => 'Entrega',
            'priority' => 'Prioridad',
            'tag' => 'Etiqueta',
            'body' => 'Texto',
            'notes_markdown' => 'Notas',
        ];
    @endphp

    <!-- Timeline -->
    <div class="divide-y rounded-lg app-surface app-border">
        @forelse($logs as $log)
            @php
                $badgeStyle = match($log->action) {
                    'reverted' => 'text-warn border-amber-500/30 bg-amber-500/10',
                    'trashed', 'force_deleted', 'comment_trashed', 'attachment_trashed' => 'text-crit border-red-500/30 bg-red-500/10',
                    default => 'text-ok border-emerald-500/30 bg-emerald-500/10',
                };
                $old = is_array($log->old_values) ? $log->old_values : [];
                $new = is_array($log->new_values) ? $log->new_values : [];
                $diffKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
            @endphp
            <div wire:key="log-{{ $log->id }}" class="flex flex-col gap-2 p-3.5 text-[12px] sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border px-2 py-0.5 text-[10.5px] font-medium {{ $badgeStyle }}">
                            {{ $log->actionLabel() }}
                        </span>
                        <span class="font-semibold">{{ $log->subject_label }}</span>
                        <span class="font-mono text-[10.5px] app-subtle">{{ $entityMap[class_basename($log->subject_type)] ?? class_basename($log->subject_type) }}</span>
                        @if($log->revert_entries_exists)
                            <span class="rounded bg-amber-500/15 px-1.5 py-0.5 font-mono text-[10px] text-warn">Revertido</span>
                        @endif
                    </div>

                    @if(!empty($diffKeys))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($diffKeys as $dk)
                                <span class="inline-flex flex-wrap items-center gap-1 rounded border px-2 py-0.5 text-[11px] app-border" style="background-color: var(--hover);">
                                    <span class="font-medium app-subtle">{{ $fieldNames[$dk] ?? $dk }}:</span>
                                    @if(array_key_exists($dk, $old))
                                        <span class="text-crit">{{ \Illuminate\Support\Str::limit($formatValue($old[$dk]), 40) }}</span>
                                        <span class="app-subtle">→</span>
                                    @endif
                                    <span class="text-ok">{{ \Illuminate\Support\Str::limit($formatValue($new[$dk] ?? null), 60) }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <div class="font-mono text-[10.5px] tabular-nums app-subtle">
                        {{ $log->created_at?->format('d/m/Y H:i:s') }} · {{ $log->user?->name ?? 'Sistema' }}
                        @if($log->project) · {{ $log->project->name }} @endif
                        @if($log->batch_uuid) · lote {{ \Illuminate\Support\Str::limit($log->batch_uuid, 8, '') }} @endif
                    </div>
                </div>
                @if($log->is_reversible && !$log->revert_entries_exists)
                    <button wire:click="revertLog({{ $log->id }})"
                            class="shrink-0 rounded-md border px-2.5 py-1 text-[11.5px] font-medium app-border hover:border-emerald-500 hover:text-ok">
                        Deshacer / Restaurar
                    </button>
                @endif
            </div>
        @empty
            <div class="p-10 text-center text-[12.5px] app-subtle">No hay entradas que coincidan con los filtros.</div>
        @endforelse
    </div>

    <div>{{ $logs->links() }}</div>
</div>
