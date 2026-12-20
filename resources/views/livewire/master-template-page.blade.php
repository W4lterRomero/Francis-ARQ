<div class="mx-auto max-w-7xl space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Plantilla Maestra</h1>
            <p class="text-xs app-muted">{{ $phases->count() }} fases · {{ $totalTasks }} tareas base heredadas por cada nuevo proyecto.</p>
        </div>
    </div>

    <!-- Non-destructive Sync Bar -->
    <div class="flex flex-col gap-3 rounded-lg p-4 app-surface sm:flex-row sm:items-center sm:justify-between text-xs">
        <div>
            <div class="font-semibold">Sincronizar con proyecto existente</div>
            <p class="app-muted">Solo agrega fases o tareas nuevas. Nunca borra checks, notas, comentarios ni fotos existentes.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model="syncProjectId" class="rounded-md border bg-transparent px-2.5 py-1.5 outline-none app-border">
                <option value="" class="bg-zinc-900">Seleccionar proyecto…</option>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" class="bg-zinc-900">{{ $p->name }}</option>
                @endforeach
            </select>
            <button wire:click="previewSync" class="rounded-md border px-3 py-1.5 app-border app-hover">Vista previa</button>
        </div>
    </div>

    @if($syncPreview !== null)
        <div class="rounded-lg border border-emerald-500/40 bg-emerald-500/5 p-4 text-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="font-semibold text-emerald-400">Vista previa: +{{ $syncPreview['new_phases'] }} fases nuevas, +{{ $syncPreview['new_tasks'] }} tareas nuevas</span>
                <div class="flex gap-2">
                    <button wire:click="$set('syncPreview', null)" class="app-muted">Cancelar</button>
                    @if($syncPreview['new_tasks'] > 0 || $syncPreview['new_phases'] > 0)
                        <button wire:click="applySync" class="rounded bg-emerald-500 px-3 py-1 font-semibold text-zinc-950">Confirmar sincronización</button>
                    @endif
                </div>
            </div>
            @if(count($syncPreview['items']) > 0)
                <ul class="max-h-40 overflow-y-auto space-y-1 font-mono text-[11px] app-muted">
                    @foreach($syncPreview['items'] as $it)
                        <li>• {{ $it['label'] }}</li>
                    @endforeach
                </ul>
            @else
                <p class="app-muted">El proyecto ya está al día con la Plantilla Maestra.</p>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <!-- Phases -->
        <div class="space-y-2 lg:col-span-4">
            <form wire:submit="addPhase" class="space-y-2 rounded-lg p-3 text-[12px] app-surface">
                <div class="font-mono text-[10.5px] uppercase tracking-wider app-subtle">Nueva fase base</div>
                <input wire:model="newPhaseCode" type="text" placeholder="Código (ej. DETALLES)" required class="h-8 w-full rounded border bg-transparent px-2.5 font-mono uppercase outline-none focus:border-emerald-500 app-border">
                <input wire:model="newPhaseName" type="text" placeholder="Nombre descriptivo de la fase" required class="h-8 w-full rounded border bg-transparent px-2.5 outline-none focus:border-emerald-500 app-border">
                <button type="submit" class="h-8 w-full rounded bg-emerald-500 font-semibold text-zinc-950 transition hover:bg-emerald-400">+ Agregar fase</button>
            </form>

            <div class="space-y-1">
                @foreach($phases as $phase)
                    <div wire:key="tpl-phase-{{ $phase->id }}"
                         class="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-xs transition {{ $activePhase && $activePhase->id === $phase->id ? 'border-emerald-500/60 bg-emerald-500/10' : 'app-surface app-hover' }}">
                        <button wire:click="$set('activePhaseId', {{ $phase->id }})" class="min-w-0 flex-1 text-left">
                            <div class="font-mono font-semibold">{{ $phase->code }}</div>
                            <div class="truncate app-muted">{{ $phase->name }}</div>
                        </button>
                        <span class="font-mono text-[10px] app-subtle">{{ $phase->tasks_count }}</span>
                        <button wire:click="trashPhase({{ $phase->id }})" class="text-xs app-muted hover:text-red-400">×</button>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Tasks -->
        <div class="rounded-lg app-surface lg:col-span-8">
            @if($activePhase)
                <div class="border-b px-4 py-3 app-border">
                    <div class="font-mono text-xs font-semibold text-emerald-500">{{ $activePhase->code }}</div>
                    <div class="text-sm font-semibold">{{ $activePhase->name }} ({{ $tasks->count() }} tareas)</div>
                </div>
                <div class="divide-y app-border text-sm">
                    @foreach($tasks as $task)
                        <div wire:key="tpl-task-{{ $task->id }}" class="flex items-center gap-2 px-4 py-2">
                            <input type="text" value="{{ $task->title }}"
                                   wire:change="updateTaskTitle({{ $task->id }}, $event.target.value)"
                                   class="flex-1 rounded bg-transparent px-1 py-0.5 text-sm outline-none focus:bg-zinc-800/40 focus:ring-1 focus:ring-emerald-500/40">
                            <button wire:click="trashTask({{ $task->id }})" class="text-xs app-muted hover:text-red-400">×</button>
                        </div>
                    @endforeach
                </div>
                <form wire:submit="addTask" class="flex gap-2 border-t p-3 app-border">
                    <input wire:model="newTaskTitle" type="text" placeholder="+ Nueva tarea base en {{ $activePhase->code }}…"
                           class="flex-1 rounded-md border bg-transparent px-3 py-1.5 text-sm outline-none focus:border-emerald-500 app-border">
                    <button type="submit" class="rounded-md bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-zinc-950">Agregar</button>
                </form>
            @endif
        </div>
    </div>
</div>
