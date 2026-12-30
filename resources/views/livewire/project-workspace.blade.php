<div class="mx-auto max-w-[1600px] space-y-3"
     x-data="{
         selectedIndex: 0,
         editingTaskId: null,
         editingTaskTitle: '',
         projectDropdown: false,
         focusMode: localStorage.getItem('fp_focus_mode') === 'true',
         dragActive: false,
         dragTarget: true,
         pendingIds: [],
         lightboxOpen: false,
         lightboxIndex: 0,
         lightboxItems: [],
         noteSaveState: '',
         uploadStatus: '',
         uploadProgress: 0,
         toggleFocusMode() {
             this.focusMode = !this.focusMode;
             localStorage.setItem('fp_focus_mode', this.focusMode ? 'true' : 'false');
         },
         taskIds() {
             return Array.from(document.querySelectorAll('[data-task-row]')).map(el => Number(el.dataset.taskId));
         },
         currentTaskId() {
             const ids = this.taskIds();
             return ids[this.selectedIndex] ?? null;
         },
         startDragCheck(taskId, isCompleted) {
             this.dragActive = true;
             this.dragTarget = !isCompleted;
             this.pendingIds = [taskId];
         },
         enterDragCheck(taskId) {
             if (!this.dragActive) return;
             if (!this.pendingIds.includes(taskId)) {
                 this.pendingIds.push(taskId);
             }
         },
         finishDragCheck() {
             if (!this.dragActive) return;
             const ids = [...this.pendingIds];
             const target = this.dragTarget;
             this.dragActive = false;
             this.pendingIds = [];
             if (ids.length === 1) {
                 $wire.toggleTask(ids[0], target);
             } else if (ids.length > 1) {
                 $wire.bulkToggleTasks(ids, target);
             }
         },
         isPending(taskId) {
             return this.dragActive && this.pendingIds.includes(taskId);
         },
         openLightbox(items, idx = 0) {
             this.lightboxItems = items;
             this.lightboxIndex = idx;
             this.lightboxOpen = true;
         },
         handleFileUpload(file) {
             if (!file) return;
             this.uploadStatus = file.type.startsWith('image/') ? 'Comprimiendo WebP…' : 'Preparando archivo…';
             this.uploadProgress = 15;
             window.compressImageToWebP(file).then((compressed) => {
                 this.uploadStatus = 'Subiendo…';
                 this.uploadProgress = 35;
                 $wire.upload(
                     'uploadFile',
                     compressed,
                     () => { this.uploadStatus = ''; this.uploadProgress = 0; },
                     () => { this.uploadStatus = 'Error al subir'; this.uploadProgress = 0; },
                     (e) => { this.uploadProgress = Math.max(35, e.detail.progress || 0); }
                 );
             });
         },
         handlePaste(e) {
             if (!@js((bool) $drawerTaskId) && !this.currentTaskId()) return;
             const items = e.clipboardData?.items || [];
             for (const item of items) {
                 if (item.type && item.type.startsWith('image/')) {
                     e.preventDefault();
                     const file = item.getAsFile();
                     if (file) {
                         if (!@js((bool) $drawerTaskId) && this.currentTaskId()) {
                             $wire.openDrawer(this.currentTaskId(), 'fotos').then(() => this.handleFileUpload(file));
                         } else {
                             this.handleFileUpload(file);
                         }
                     }
                     break;
                 }
             }
         },
         goToNextPhase() {
             const pIds = @js($phases->pluck('id')->values()->all());
             const idx = pIds.indexOf(@js($activePhaseId));
             if (idx !== -1 && pIds[idx + 1]) $wire.selectPhase(pIds[idx + 1]);
         }
     }"
     @pointerup.window="finishDragCheck()"
     @paste.window="handlePaste($event)"
     @keydown.window="
         const tag = ($event.target.tagName || '').toLowerCase();
         const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || $event.target.isContentEditable;
         if (lightboxOpen) {
             if ($event.key === 'Escape') { lightboxOpen = false; }
             if ($event.key === 'ArrowRight') { lightboxIndex = (lightboxIndex + 1) % lightboxItems.length; }
             if ($event.key === 'ArrowLeft') { lightboxIndex = (lightboxIndex - 1 + lightboxItems.length) % lightboxItems.length; }
             return;
         }
         if (($event.ctrlKey || $event.metaKey) && $event.key.toLowerCase() === 'z' && !typing) {
             $event.preventDefault();
             $wire.undoLast();
             return;
         }
         if (typing) return;
         const ids = taskIds();
         if ($event.key === '/') { $event.preventDefault(); $refs.taskSearch?.focus(); }
         else if ($event.key === 'p' || $event.key === 'P') { $event.preventDefault(); projectDropdown = !projectDropdown; }
         else if ($event.key === 'f' || $event.key === 'F') { $event.preventDefault(); $wire.cycleFilter(); }
         else if ($event.key === 'n' || $event.key === 'N') { $event.preventDefault(); $refs.newTaskInput?.focus(); }
         else if ($event.key === 'j' || $event.key === 'J' || $event.key === 'ArrowDown') {
             if (ids.length) { $event.preventDefault(); selectedIndex = Math.min(ids.length - 1, selectedIndex + 1); }
         }
         else if ($event.key === 'k' || $event.key === 'K' || $event.key === 'ArrowUp') {
             if (ids.length) { $event.preventDefault(); selectedIndex = Math.max(0, selectedIndex - 1); }
         }
         else if ($event.key === ' ' && $event.shiftKey) {
             $event.preventDefault();
             $wire.toggleActivePhase(true);
         }
         else if ($event.key === ' ' || $event.key === 'x' || $event.key === 'X') {
             const tid = currentTaskId();
             if (tid) {
                 $event.preventDefault();
                 $wire.toggleTask(tid, null);
                 if (@js($quickFlow) && selectedIndex < ids.length - 1) selectedIndex++;
             }
         }
         else if ($event.key === 'd' || $event.key === 'D' || $event.key === 'Enter') {
             const tid = currentTaskId();
             if (tid) { $event.preventDefault(); $wire.openDrawer(tid, 'notas'); }
         }
         else if ($event.key === 'c' || $event.key === 'C') {
             const tid = currentTaskId();
             if (tid) { $event.preventDefault(); $wire.openDrawer(tid, 'comentarios'); }
         }
         else if ($event.key === 'e' || $event.key === 'E') {
             const tid = currentTaskId();
             if (tid) {
                 $event.preventDefault();
                 const el = document.querySelector(`[data-task-id='${tid}']`);
                 editingTaskId = tid;
                 editingTaskTitle = el?.dataset.taskTitle || '';
                 $nextTick(() => document.getElementById('inline-edit-' + tid)?.focus());
             }
         }
         else if ($event.key === '[' || $event.key === ']') {
             const pIds = @js($phases->pluck('id')->values()->all());
             const idx = pIds.indexOf(@js($activePhaseId));
             if (idx !== -1) {
                 const next = $event.key === ']' ? Math.min(pIds.length - 1, idx + 1) : Math.max(0, idx - 1);
                 if (pIds[next]) $wire.selectPhase(pIds[next]);
             }
         }
         else if (/^[1-9]$/.test($event.key)) {
             const pIds = @js($phases->pluck('id')->values()->all());
             const target = pIds[Number($event.key) - 1];
             if (target) $wire.selectPhase(target);
         }
         else if ($event.key === 'Escape' && @js((bool) $drawerTaskId)) {
             $wire.closeDrawer();
         }
     ">

    <!-- Compact Header (56px) -->
    <div class="flex min-h-[56px] flex-col gap-2.5 rounded-lg px-3.5 py-2.5 app-surface lg:flex-row lg:items-center lg:justify-between lg:gap-4">
        <div class="relative flex min-w-0 flex-1 items-center gap-2">
            <button @click="projectDropdown = !projectDropdown"
                    class="flex min-w-0 max-w-full items-center gap-1.5 rounded-md border px-2.5 py-1 text-[14.5px] font-semibold tracking-tight transition app-border app-hover">
                <span class="truncate">{{ $project->name }}</span>
                <svg class="h-3.5 w-3.5 shrink-0 app-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
            </button>

            <div x-show="projectDropdown" x-cloak @click.outside="projectDropdown = false"
                 class="absolute left-0 top-10 z-40 w-72 rounded-lg p-1.5 shadow-2xl app-surface">
                <div class="px-2 py-1 font-mono text-[10px] uppercase app-subtle">Cambiar proyecto (P)</div>
                @foreach($otherProjects as $op)
                    <a href="{{ route('projects.show', $op) }}"
                       class="block truncate rounded px-2.5 py-1.5 text-[12px] app-hover {{ $op->id === $project->id ? 'text-ok font-medium' : 'app-muted' }}">
                        {{ $op->name }}
                    </a>
                @endforeach
            </div>

            <span class="hidden shrink-0 whitespace-nowrap rounded-full border px-2 py-0.5 text-[11px] font-medium app-border app-subtle xl:inline">
                {{ \App\Models\Project::STATUSES[$project->status] ?? $project->status }}
            </span>

            <button @click="toggleFocusMode()" title="Colapsar / mostrar Datos importantes"
                    class="hidden shrink-0 whitespace-nowrap rounded border px-2 py-0.5 text-[11px] transition app-border app-muted app-hover md:inline-flex items-center gap-1">
                <span x-text="focusMode ? 'Mostrar datos' : 'Modo enfoque'"></span>
            </button>
        </div>

        <div class="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
            <!-- Global Progress -->
            <div class="flex shrink-0 items-center gap-2">
                <div class="w-32 xl:w-40">
                    <div class="mb-1 flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-mono font-semibold tabular-nums {{ $progressPct >= 100 ? 'text-ok' : ($progressPct > 0 ? 'text-warn' : 'app-subtle') }}">{{ $progressPct }}%</span>
                        <span class="font-mono tabular-nums app-subtle">{{ $completedTasks }}/{{ $totalTasks }}</span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bar-track">
                        <div class="h-full rounded-full bg-emerald-500 transition-all duration-200"
                             style="width: {{ min(100, $progressPct) }}%"></div>
                    </div>
                </div>
            </div>

            <a href="{{ route('site.office', $project) }}" class="bg-brand shrink-0 rounded-md px-3 py-1.5 text-center text-[12px] font-medium transition">Obra</a>

            <!-- Tabs -->
            <div class="flex shrink-0 items-center gap-0.5 rounded-md border p-0.5 text-[12px] app-border" style="background-color: var(--bg);">
                @foreach([
                    'checklist' => 'Checklist',
                    'notas' => 'Notas y Fotos',
                    'logs' => 'Logs',
                    'ajustes' => 'Ajustes',
                ] as $tk => $tl)
                    <button wire:click="$set('tab', '{{ $tk }}')"
                            class="whitespace-nowrap rounded px-2.5 py-1 transition duration-150 {{ $tab === $tk ? 'bg-emerald-500/15 text-ok font-medium' : 'app-muted app-hover' }}">
                        {{ $tl }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Collapsible Bento Row (shown on checklist tab so other tabs open right at top) -->
    @if($tab === 'checklist')
    <div x-show="!focusMode" x-transition.opacity.duration.150ms class="grid grid-cols-1 gap-3 lg:grid-cols-12">
        <!-- Datos importantes (~67%) -->
        <div class="rounded-lg p-3.5 app-surface lg:col-span-8">
            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[13px] font-semibold tracking-tight">Datos importantes</h2>
                <div class="flex items-center gap-1.5 text-[11.5px]">
                    <button wire:click="saveCustomFieldsAsDefault" class="whitespace-nowrap rounded border px-2 py-0.5 app-border app-muted app-hover">Guardar esquema</button>
                    <button wire:click="$toggle('showAddCustomField')" class="bg-brand-soft whitespace-nowrap rounded px-2 py-0.5 font-medium transition">+ Agregar campo</button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-x-5 gap-y-2.5 text-[12.5px] sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="block text-[11px] app-subtle">Cliente</label>
                    <input type="text" value="{{ $project->client_name }}" wire:change="updateProjectField('client_name', $event.target.value)"
                           placeholder="—" class="inline-kv-input w-full rounded-sm bg-transparent py-0.5">
                </div>
                <div>
                    <label class="block text-[11px] app-subtle">Ubicación</label>
                    <input type="text" value="{{ $project->location }}" wire:change="updateProjectField('location', $event.target.value)"
                           placeholder="—" class="inline-kv-input w-full rounded-sm bg-transparent py-0.5">
                </div>
                <div>
                    <label class="block text-[11px] app-subtle">Escala base</label>
                    <input type="text" value="{{ $project->base_scale }}" wire:change="updateProjectField('base_scale', $event.target.value)"
                           class="inline-kv-input w-full rounded-sm bg-transparent py-0.5 font-mono text-[12px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[11px] app-subtle">Entrega</label>
                    <input type="date" value="{{ $project->due_date?->format('Y-m-d') }}" wire:change="updateProjectField('due_date', $event.target.value)"
                           class="inline-kv-input w-full rounded-sm bg-transparent py-0.5 font-mono text-[12px] tabular-nums">
                </div>
                <div>
                    <label class="block text-[11px] app-subtle">Responsable</label>
                    <input type="text" value="{{ $project->responsible }}" wire:change="updateProjectField('responsible', $event.target.value)"
                           placeholder="—" class="inline-kv-input w-full rounded-sm bg-transparent py-0.5">
                </div>
                <div>
                    <label class="block text-[11px] app-subtle">Revisión</label>
                    <input type="text" value="{{ $project->revision }}" wire:change="updateProjectField('revision', $event.target.value)"
                           class="inline-kv-input w-full rounded-sm bg-transparent py-0.5 font-mono text-[12px]">
                </div>
                <div>
                    <label class="block text-[11px] app-subtle">Estado</label>
                    <select wire:change="updateProjectField('status', $event.target.value)"
                            class="select-clean inline-kv-input w-full cursor-pointer rounded-sm bg-transparent py-0.5 text-[12px] outline-none">
                        @foreach(\App\Models\Project::STATUSES as $sk => $sl)
                            <option value="{{ $sk }}" @selected($project->status === $sk) class="bg-zinc-900">{{ $sl }}</option>
                        @endforeach
                    </select>
                </div>

                @foreach($project->custom_fields ?? [] as $cf)
                    <div wire:key="cf-{{ $cf['id'] ?? $loop->index }}" class="group">
                        <div class="flex items-center justify-between">
                            <label class="block truncate text-[11px] app-subtle">{{ $cf['label'] ?? 'Campo' }}</label>
                            <button wire:click="removeCustomField('{{ $cf['id'] }}')" class="hidden text-[11px] text-crit group-hover:inline">×</button>
                        </div>
                        <input type="{{ ($cf['type'] ?? 'texto') === 'numero' ? 'number' : (($cf['type'] ?? 'texto') === 'fecha' ? 'date' : 'text') }}"
                               value="{{ $cf['value'] ?? '' }}"
                               wire:change="updateCustomFieldValue('{{ $cf['id'] }}', $event.target.value)"
                               placeholder="—"
                               class="inline-kv-input w-full rounded-sm bg-transparent py-0.5">
                    </div>
                @endforeach
            </div>

            @if($showAddCustomField)
                <form wire:submit="addCustomField" class="mt-3 flex flex-wrap items-center gap-2 border-t pt-2.5 text-[12px] app-border">
                    <input wire:model="newCfLabel" type="text" placeholder="Nombre del campo (ej. Área m²)" required
                           class="flex-1 min-w-[160px] rounded-md border bg-transparent px-2.5 py-1 outline-none focus:border-emerald-500 app-border">
                    <select wire:model="newCfType" class="rounded-md border bg-transparent px-2 py-1 outline-none app-border">
                        <option value="texto" class="bg-zinc-900">Texto</option>
                        <option value="numero" class="bg-zinc-900">Número</option>
                        <option value="fecha" class="bg-zinc-900">Fecha</option>
                        <option value="enlace" class="bg-zinc-900">Enlace</option>
                    </select>
                    <button type="submit" class="rounded-md bg-emerald-500 px-3 py-1 font-semibold text-zinc-950">Agregar</button>
                </form>
            @endif
        </div>

        <!-- Shortcuts (~33%, hidden on small touch screens) -->
        <div class="hidden rounded-lg p-3.5 app-surface md:flex md:flex-col md:justify-between gap-2.5 lg:col-span-4">
            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-[13px] font-semibold tracking-tight">Shortcuts</h2>
                    <button @click="$dispatch('open-shortcuts')" class="font-mono text-[10.5px] text-ok hover:underline">Shift+?</button>
                </div>
                <div class="grid grid-cols-2 gap-1.5 text-[11.5px] app-muted">
                    <div class="flex items-center gap-1.5"><kbd class="rounded border px-1 font-mono text-[10px] app-border">J/K</kbd> Navegar</div>
                    <div class="flex items-center gap-1.5"><kbd class="rounded border px-1 font-mono text-[10px] app-border">Espacio</kbd> Check</div>
                    <div class="flex items-center gap-1.5"><kbd class="rounded border px-1 font-mono text-[10px] app-border">D</kbd> Drawer</div>
                    <div class="flex items-center gap-1.5"><kbd class="rounded border px-1 font-mono text-[10px] app-border">E</kbd> Editar</div>
                    <div class="flex items-center gap-1.5"><kbd class="rounded border px-1 font-mono text-[10px] app-border">Ctrl+V</kbd> Foto</div>
                    <div class="flex items-center gap-1.5"><kbd class="rounded border px-1 font-mono text-[10px] app-border">Ctrl+Z</kbd> Deshacer</div>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-1.5 border-t pt-2 text-[11.5px] app-border">
                <button wire:click="toggleActivePhase(true)" class="rounded border px-2 py-1 text-ok app-border app-hover">Marcar fase</button>
                <button wire:click="cycleFilter" class="rounded border px-2 py-1 app-border app-hover">Solo: {{ ucfirst($taskFilter) }}</button>
                <button wire:click="toggleQuickFlow" class="rounded border px-2 py-1 app-border app-hover {{ $quickFlow ? 'text-ok' : 'app-muted' }}">
                    Flujo rápido: {{ $quickFlow ? 'ON' : 'OFF' }}
                </button>
                <button wire:click="undoLast" class="rounded border px-2 py-1 app-border app-hover">Deshacer</button>
            </div>
        </div>
    </div>
    @endif

    <!-- TAB: CHECKLIST (Internal Split: 232px rail + Main Checklist) -->
    @if($tab === 'checklist')
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start">
            <!-- Mobile / Tablet Phase Selector (<1024px) -->
            <div class="space-y-2 lg:hidden">
                <select wire:change="selectPhase($event.target.value)"
                        class="w-full rounded-md border px-3 py-2 text-[13px] font-medium app-surface app-border">
                    @foreach($phases as $phase)
                        <option value="{{ $phase->id }}" @selected($activePhase && $activePhase->id === $phase->id) class="bg-zinc-900">
                            {{ $phase->code }} — {{ $phase->name }} ({{ $phase->completed_tasks_count }}/{{ $phase->tasks_count }})
                        </option>
                    @endforeach
                </select>
                <div class="flex gap-1.5 overflow-x-auto pb-1">
                    @foreach($phases as $phase)
                        @php $isAct = $activePhase && $activePhase->id === $phase->id; @endphp
                        <button wire:click="selectPhase({{ $phase->id }})"
                                class="shrink-0 rounded-full border px-2.5 py-1 font-mono text-[10.5px] tabular-nums {{ $isAct ? 'border-emerald-500 bg-emerald-500/15 text-ok font-semibold' : 'app-surface app-border app-muted' }}">
                            {{ $phase->code }} {{ $phase->completed_tasks_count }}/{{ $phase->tasks_count }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Desktop Left Phase Rail (232px) -->
            <div class="hidden w-[232px] shrink-0 flex-col rounded-lg app-surface lg:flex">
                <div class="flex items-center justify-between border-b px-3 py-2 app-border">
                    <span class="text-[11.5px] font-semibold uppercase tracking-wider app-subtle">Fases ({{ $phases->count() }})</span>
                </div>

                <div x-init="if (window.Sortable) { new Sortable($el, { handle: '.phase-handle', animation: 150, ghostClass: 'sortable-ghost', onEnd: () => { const ids = Array.from($el.children).map(c => Number(c.dataset.phaseId)).filter(Boolean); $wire.reorderPhases(ids); } }); }"
                     class="divide-y app-border">
                    @foreach($phases as $phase)
                        @php
                            $pt = $phase->tasks_count;
                            $pd = $phase->completed_tasks_count;
                            $pp = $pt > 0 ? round(($pd / $pt) * 100) : 0;
                            $isAct = $activePhase && $activePhase->id === $phase->id;
                        @endphp
                        <div wire:key="phase-{{ $phase->id }}" data-phase-id="{{ $phase->id }}"
                             class="group relative px-2.5 py-2 transition duration-150 {{ $isAct ? 'bg-emerald-500/10' : 'app-hover' }}">
                            @if($isAct)
                                <span class="absolute inset-y-0 left-0 w-[2px] bg-emerald-500"></span>
                            @endif

                            @if($editingPhaseId === $phase->id)
                                <form wire:submit="saveEditPhase" class="space-y-1.5 text-[11.5px]">
                                    <input wire:model="editingPhaseCode" type="text" class="w-full rounded border bg-transparent px-1.5 py-0.5 font-mono uppercase app-border">
                                    <input wire:model="editingPhaseName" type="text" class="w-full rounded border bg-transparent px-1.5 py-0.5 app-border">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" wire:click="$set('editingPhaseId', null)" class="text-[10.5px] app-muted">Cancelar</button>
                                        <button type="submit" class="rounded bg-emerald-500 px-2 py-0.5 text-[10.5px] font-semibold text-zinc-950">OK</button>
                                    </div>
                                </form>
                            @else
                                <div class="flex items-center gap-1.5">
                                    <span class="phase-handle cursor-grab opacity-0 transition group-hover:opacity-60 app-subtle" title="Reordenar">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="9" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="18" r="1"/></svg>
                                    </span>
                                    <button wire:click="selectPhase({{ $phase->id }})" class="min-w-0 flex-1 text-left">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="truncate font-mono text-[11.5px] font-semibold {{ $isAct ? 'text-ok' : '' }}">{{ $phase->code }}</span>
                                            <span class="font-mono text-[10.5px] tabular-nums shrink-0 {{ $pp === 100 && $pt > 0 ? 'text-ok' : ($pp > 0 ? 'text-warn' : 'app-subtle') }}">{{ $pd }}/{{ $pt }}</span>
                                        </div>
                                        <div class="truncate text-[11px] app-muted">{{ $phase->name }}</div>
                                    </button>
                                    <div class="hidden items-center gap-0.5 group-hover:flex">
                                        <button wire:click="startEditPhase({{ $phase->id }})" title="Renombrar" class="rounded p-0.5 app-subtle hover:text-ok">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        </button>
                                        <button wire:click="duplicatePhase({{ $phase->id }})" title="Duplicar" class="rounded p-0.5 app-subtle hover:text-ok">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><rect width="13" height="13" x="9" y="9" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                        </button>
                                        <button wire:click="trashPhase({{ $phase->id }})" wire:confirm="¿Enviar fase a papelera?" title="Papelera" class="rounded p-0.5 app-subtle hover:text-crit">
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-1.5 h-[2px] w-full overflow-hidden rounded-full bar-track">
                                    <div class="h-full rounded-full bg-emerald-500 transition-all duration-200" style="width: {{ $pp }}%"></div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if($showNewPhaseForm)
                    <form wire:submit="createPhase" class="space-y-1.5 border-t p-2.5 text-[11.5px] app-border">
                        <input wire:model="newPhaseCode" type="text" placeholder="CÓDIGO" required class="w-full rounded border bg-transparent px-2 py-1 font-mono uppercase outline-none focus:border-emerald-500 app-border">
                        <input wire:model="newPhaseName" type="text" placeholder="Nombre de la fase" required class="w-full rounded border bg-transparent px-2 py-1 outline-none focus:border-emerald-500 app-border">
                        <div class="flex justify-end gap-1.5">
                            <button type="button" wire:click="$set('showNewPhaseForm', false)" class="app-muted">Cancelar</button>
                            <button type="submit" class="rounded bg-emerald-500 px-2.5 py-0.5 font-semibold text-zinc-950">Crear</button>
                        </div>
                    </form>
                @else
                    <button wire:click="$set('showNewPhaseForm', true)"
                            class="border-t px-3 py-2 text-left text-[12px] font-medium text-ok transition app-border app-hover">
                        + Nueva fase
                    </button>
                @endif
            </div>

            <!-- Main Checklist Panel -->
            <div class="min-w-0 flex-1 rounded-lg app-surface">
                @if($activePhase)
                    <!-- Phase Action Bar -->
                    <div class="flex flex-col gap-2 border-b px-3.5 py-2.5 app-border sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="rounded bg-emerald-500/15 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-ok">{{ $activePhase->code }}</span>
                            <h3 class="truncate text-[14px] font-semibold">{{ $activePhase->name }}</h3>
                            <span class="font-mono text-[11.5px] tabular-nums app-subtle">{{ $activePhase->completed_tasks_count }}/{{ $activePhase->tasks_count }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input x-ref="taskSearch" wire:model.live.debounce.200ms="taskSearch" type="text" placeholder="Buscar… (/)"
                                   class="h-7 w-36 rounded-md border bg-transparent px-2 text-[12px] outline-none focus:border-emerald-500 app-border sm:w-44">
                            <div class="flex rounded-md border p-0.5 text-[11.5px] app-border">
                                @foreach(['todas' => 'Todas', 'pendientes' => 'Pendientes', 'completadas' => 'Hechas'] as $fk => $fl)
                                    <button wire:click="$set('taskFilter', '{{ $fk }}')"
                                            class="rounded px-2 py-0.5 transition {{ $taskFilter === $fk ? 'bg-emerald-500/15 text-ok font-medium' : 'app-muted' }}">
                                        {{ $fl }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Task Rows (compact 38-42px desktop, 44px touch on mobile) -->
                    <div x-init="if (window.Sortable) { new Sortable($el, { handle: '.task-handle', animation: 120, ghostClass: 'sortable-ghost', chosenClass: 'sortable-chosen', onEnd: () => { const ids = Array.from($el.querySelectorAll('[data-task-row]')).map(c => Number(c.dataset.taskId)).filter(Boolean); $wire.reorderTasks(ids); } }); }"
                         class="divide-y select-none app-border">
                        @forelse($tasks as $index => $task)
                            @php
                                $tokens = $task->resolved_rgb_tokens;
                                $priorityClass = match($task->priority) {
                                    'critica' => 'border-red-500/40 bg-red-500/10 text-crit',
                                    'alta' => 'border-amber-500/40 bg-amber-500/10 text-warn',
                                    default => '',
                                };
                                $isBatchSelected = in_array((string) $task->id, array_map('strval', $selectedTaskIds), true);
                            @endphp
                            <div wire:key="task-{{ $task->id }}"
                                 data-task-row
                                 data-task-id="{{ $task->id }}"
                                 data-task-title="{{ $task->title }}"
                                 @click="selectedIndex = {{ $index }}"
                                 :class="[
                                     selectedIndex === {{ $index }} ? 'border-l-2 border-l-emerald-500' : 'border-l-2 border-l-transparent',
                                     isPending({{ $task->id }}) ? 'bg-emerald-500/10' : ''
                                 ]"
                                 style="{{ $isBatchSelected ? 'background-color: rgba(16,185,129,0.10);' : '' }}"
                                 class="group flex min-h-[40px] items-center gap-2 px-2.5 py-1.5 transition duration-150 app-hover">

                                <!-- GripVertical (visible on hover/focus) -->
                                <span class="task-handle hidden cursor-grab app-subtle opacity-0 transition group-hover:opacity-70 sm:inline">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="9" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="18" r="1"/></svg>
                                </span>

                                <!-- Batch checkbox -->
                                <input type="checkbox" wire:model.live="selectedTaskIds" value="{{ $task->id }}" @click.stop
                                       title="Seleccionar en lote"
                                       class="h-3.5 w-3.5 shrink-0 rounded opacity-20 transition group-hover:opacity-100 checked:opacity-100 accent-emerald-500">

                                <!-- Primary Check (min 44px touch wrapper on mobile, crisp 18px box) -->
                                <button type="button"
                                        @pointerdown.prevent.stop="startDragCheck({{ $task->id }}, {{ $task->is_completed ? 'true' : 'false' }})"
                                        @pointerenter="enterDragCheck({{ $task->id }})"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center sm:h-6 sm:w-6"
                                        aria-label="Marcar tarea">
                                    <span class="flex h-[18px] w-[18px] items-center justify-center rounded-[4px] border transition duration-150 {{ $task->is_completed ? 'border-emerald-500 bg-emerald-500 text-zinc-950' : 'border-zinc-500 group-hover:border-emerald-400' }}"
                                          :class="isPending({{ $task->id }}) ? (dragTarget ? '!border-emerald-500 !bg-emerald-500 !text-zinc-950' : '!border-zinc-500 !bg-transparent') : ''">
                                        @if($task->is_completed)
                                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                        @endif
                                    </span>
                                </button>

                                <!-- Title & inline metadata -->
                                <div class="min-w-0 flex-1 flex flex-col gap-0.5 sm:flex-row sm:items-center sm:gap-2">
                                    <template x-if="editingTaskId === {{ $task->id }}">
                                        <form @submit.prevent="$wire.updateTaskField({{ $task->id }}, 'title', editingTaskTitle); editingTaskId = null;" class="flex-1">
                                            <input id="inline-edit-{{ $task->id }}" x-model="editingTaskTitle" type="text"
                                                   @keydown.escape="editingTaskId = null"
                                                   @blur="$wire.updateTaskField({{ $task->id }}, 'title', editingTaskTitle); editingTaskId = null;"
                                                   class="w-full rounded border bg-transparent px-2 py-0.5 text-[13.5px] outline-none focus:border-emerald-500 app-border">
                                        </form>
                                    </template>
                                    <template x-if="editingTaskId !== {{ $task->id }}">
                                        <div @dblclick="editingTaskId = {{ $task->id }}; editingTaskTitle = @js($task->title); $nextTick(() => document.getElementById('inline-edit-{{ $task->id }}')?.focus());"
                                             class="inline-kv-input min-w-0 flex-1 cursor-text text-[13.5px] leading-snug {{ $task->is_completed ? 'line-through opacity-55' : '' }}">
                                            {{ $task->title }}
                                        </div>
                                    </template>

                                    <div class="flex flex-wrap items-center gap-1 shrink-0">
                                        @if($task->scale)
                                            <span class="rounded border px-1.5 py-0.5 font-mono text-[10.5px] tabular-nums app-border app-subtle">{{ $task->scale }}</span>
                                        @endif
                                        @if($task->priority !== 'normal')
                                            <span class="rounded border px-1.5 py-0.5 font-mono text-[10px] uppercase {{ $priorityClass }}">{{ $task->priority }}</span>
                                        @endif
                                        @foreach($tokens as $rgb)
                                            @php
                                                $std = $cadStandards->get($rgb);
                                                $hex = $std?->hex_preview ?? \App\Support\RgbHelper::toHex($rgb);
                                            @endphp
                                            <button type="button" @click.stop="window.copyRgbCode('{{ $rgb }}')"
                                                    title="Copiar RGB {{ $rgb }}{{ $std ? ' — '.$std->name : '' }}"
                                                    class="inline-flex items-center gap-1 rounded border px-1.5 py-0.5 font-mono text-[10.5px] tabular-nums transition app-border hover:border-emerald-500">
                                                <span class="rgb-swatch" style="background-color: {{ $hex }}"></span>
                                                <span>{{ $rgb }}</span>
                                            </button>
                                        @endforeach
                                        @if($task->notes_markdown)
                                            <span class="rounded border px-1 py-0.5 app-border app-subtle" title="Tiene nota">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M16 13H8M16 17H8"/></svg>
                                            </span>
                                        @endif
                                        @if($task->comments_count > 0)
                                            <span class="inline-flex items-center gap-0.5 font-mono text-[10.5px] tabular-nums app-subtle" title="Comentarios">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                                {{ $task->comments_count }}
                                            </span>
                                        @endif
                                        @if($task->attachments_count > 0)
                                            <span class="inline-flex items-center gap-0.5 font-mono text-[10.5px] tabular-nums app-subtle" title="Adjuntos">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                                {{ $task->attachments_count }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Row Actions -->
                                <div class="flex items-center gap-0.5 shrink-0">
                                    <button type="button" wire:click="openDrawer({{ $task->id }}, 'notas')" title="Abrir drawer (D)"
                                            class="rounded border px-2 py-1 text-[11px] font-medium opacity-70 transition app-border app-muted hover:border-emerald-500 hover:text-ok group-hover:opacity-100">
                                        Detalle
                                    </button>
                                    <button type="button" wire:click="trashTask({{ $task->id }})" title="Papelera"
                                            class="hidden rounded p-1 app-subtle hover:text-crit group-hover:block">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="px-4 py-12 text-center">
                                @if($taskFilter === 'pendientes')
                                    <svg class="mx-auto mb-2 h-6 w-6 text-ok" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path stroke-linecap="round" stroke-linejoin="round" d="m9 11 3 3L22 4"/></svg>
                                    <div class="text-[13px] font-medium">Fase completa — 0 pendientes</div>
                                    <button type="button" @click="goToNextPhase()" class="mt-2.5 rounded-md border px-3 py-1.5 text-[12px] font-medium text-ok app-border app-hover">
                                        Ir a siguiente fase
                                    </button>
                                @else
                                    <div class="text-[13px] app-subtle">No hay tareas que coincidan con este filtro.</div>
                                @endif
                            </div>
                        @endforelse
                    </div>

                    <!-- Add New Task (Never blocked by toasts) -->
                    <form wire:submit="addTask" class="flex items-center gap-2 border-t px-3 py-2.5 app-border">
                        <input x-ref="newTaskInput" wire:model="newTaskTitle" type="text" placeholder="+ Agregar tarea en {{ $activePhase->code }} (Enter para encadenar)…"
                               class="h-8 flex-1 rounded-md border bg-transparent px-2.5 text-[13px] outline-none focus:border-emerald-500 app-border">
                        <button type="submit" class="bg-brand h-8 rounded-md px-3.5 text-[12px] font-medium tracking-wide transition">Agregar</button>
                    </form>
                @else
                    <div class="px-6 py-14 text-center">
                        <div class="text-[14px] font-semibold">Este proyecto aún no tiene fases</div>
                        <p class="mx-auto mt-1 max-w-md text-[12.5px] app-muted">
                            Carga automáticamente las <strong>13 especialidades y 142 tareas</strong> de la Plantilla Maestra (sin borrar ningún dato existente).
                        </p>
                        <button type="button" wire:click="syncFromMasterTemplate"
                                class="bg-brand mt-4 inline-flex items-center gap-1.5 rounded-md px-4 py-2 text-[12.5px] font-medium transition">
                            Cargar 13 fases y 142 tareas
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <!-- Floating Bottom Batch Bar -->
        @if(count($selectedTaskIds) > 0)
            <div class="fixed bottom-4 left-1/2 z-40 flex -translate-x-1/2 flex-wrap items-center gap-2 rounded-lg border border-emerald-500/40 px-3.5 py-2 text-[12px] shadow-2xl app-surface">
                <span class="font-mono font-semibold text-ok tabular-nums">{{ count($selectedTaskIds) }} seleccionadas</span>
                <button wire:click="batchToggle(true)" class="rounded bg-emerald-500 px-2.5 py-1 font-semibold text-zinc-950">Completar</button>
                <button wire:click="batchToggle(false)" class="rounded border px-2 py-1 app-border app-hover">Desmarcar</button>
                <select wire:model="batchMovePhaseId" wire:change="batchMoveToPhase" class="rounded border bg-zinc-900 px-2 py-1 app-border">
                    <option value="">Mover a fase…</option>
                    @foreach($phases as $ph)
                        <option value="{{ $ph->id }}">{{ $ph->code }}</option>
                    @endforeach
                </select>
                <button wire:click="batchTrash" class="rounded border border-red-500/40 px-2 py-1 text-crit hover:bg-red-500/10">Papelera</button>
                <button wire:click="$set('selectedTaskIds', [])" class="px-1.5 app-muted">×</button>
            </div>
        @endif
    @endif

    <!-- TAB: NOTAS Y FOTOS -->
    @if($tab === 'notas')
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <div class="space-y-3 rounded-lg p-4 app-surface">
                <div class="flex items-center justify-between">
                    <h3 class="text-[13px] font-semibold">Notas generales del proyecto (Markdown)</h3>
                    <button wire:click="saveProjectNotes" class="rounded-md bg-emerald-500 px-3 py-1 text-[12px] font-semibold text-zinc-950">Guardar</button>
                </div>
                <textarea wire:model="projectNotes" rows="10" placeholder="Notas técnicas, acuerdos de cliente, pendientes de obra…"
                          class="w-full rounded-md border bg-transparent p-3 font-mono text-[12px] outline-none focus:border-emerald-500 app-border"></textarea>
                @if($project->notes_markdown)
                    <div class="rounded-md p-3 prose-safe app-surface-alt">{!! \App\Support\SafeMarkdown::render($project->notes_markdown) !!}</div>
                @endif
            </div>

            <div class="space-y-3 rounded-lg p-4 app-surface">
                <h3 class="text-[13px] font-semibold">Galería de fotos y adjuntos ({{ $allAttachments->count() }})</h3>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @forelse($allAttachments as $att)
                        <div class="overflow-hidden rounded-md border app-border">
                            @if($att->isImage())
                                <a href="{{ $att->viewUrl() }}" target="_blank" class="block aspect-video bg-zinc-900">
                                    <img src="{{ $att->viewUrl() }}" alt="{{ $att->original_name }}" class="h-full w-full object-cover">
                                </a>
                            @else
                                <a href="{{ $att->downloadUrl() }}" class="flex aspect-video items-center justify-center bg-zinc-900 font-mono text-[11px] app-muted">PDF</a>
                            @endif
                            <div class="p-2 text-[11px]">
                                <div class="truncate font-medium">{{ $att->original_name }}</div>
                                <div class="font-mono text-[10px] tabular-nums app-subtle">{{ $att->humanSize() }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="col-span-full text-[12px] app-subtle">Sube fotos desde el drawer de cualquier tarea o pega con Ctrl+V.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    <!-- TAB: LOGS -->
    @if($tab === 'logs')
        <div class="rounded-lg p-4 app-surface">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-[13px] font-semibold">Historial inmutable del proyecto</h3>
                    <p class="text-[12px] app-muted">Append-only: ninguna edición ni eliminación borra este registro.</p>
                </div>
                <div class="flex items-center gap-2 text-[12px]">
                    <a href="{{ route('exports.logs', ['format' => 'csv', 'project_id' => $project->id]) }}" class="rounded border px-2.5 py-1 app-border app-hover">CSV</a>
                    <a href="{{ route('exports.logs', ['format' => 'json', 'project_id' => $project->id]) }}" class="rounded border px-2.5 py-1 app-border app-hover">JSON</a>
                </div>
            </div>
            <div class="divide-y text-[12px] app-border">
                @forelse($projectLogs as $log)
                    <div class="flex flex-col gap-2 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded border px-1.5 py-0.5 font-mono text-[10px] app-border">{{ $log->actionLabel() }}</span>
                                <span class="truncate font-medium">{{ $log->subject_label }}</span>
                                @if($log->revert_entries_exists)
                                    <span class="rounded bg-amber-500/15 px-1.5 py-0.5 font-mono text-[10px] text-warn">Revertido</span>
                                @endif
                            </div>
                            <div class="mt-0.5 font-mono text-[10.5px] tabular-nums app-subtle">
                                {{ $log->created_at?->format('d/m/Y H:i:s') }} · {{ $log->user?->name ?? 'Sistema' }}
                                @if($log->old_values || $log->new_values)
                                    · {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }} → {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}
                                @endif
                            </div>
                        </div>
                        @if($log->is_reversible && !$log->revert_entries_exists)
                            <button wire:click="revertSpecificLog({{ $log->id }})" class="shrink-0 rounded border px-2 py-1 text-[11px] app-border hover:border-emerald-500 hover:text-ok">
                                Deshacer / Restaurar
                            </button>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center app-subtle">Sin registros aún.</p>
                @endforelse
            </div>
        </div>
    @endif

    <!-- TAB: AJUSTES -->
    @if($tab === 'ajustes')
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="space-y-3 rounded-lg p-4 text-[12.5px] app-surface">
                <h3 class="text-[13px] font-semibold">Respaldos y reportes</h3>
                <p class="app-muted">Descarga este proyecto o genera el reporte imprimible / PDF con tabla de estándares RGB.</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('exports.project.json', $project) }}" class="rounded-md border px-3 py-1.5 font-medium app-border app-hover">Exportar JSON</a>
                    <a href="{{ route('exports.project.csv', $project) }}" class="rounded-md border px-3 py-1.5 font-medium app-border app-hover">Exportar CSV</a>
                    <a href="{{ route('exports.project.print', $project) }}" target="_blank" class="rounded-md bg-emerald-500 px-3 py-1.5 font-semibold text-zinc-950 hover:bg-emerald-400">Reporte imprimible / PDF</a>
                </div>
            </div>
            <div class="space-y-2 rounded-lg p-4 text-[12.5px] app-surface">
                <h3 class="text-[13px] font-semibold">Nombre del proyecto</h3>
                <input type="text" value="{{ $project->name }}" wire:change="updateProjectField('name', $event.target.value)"
                       class="w-full rounded-md border bg-transparent px-3 py-1.5 text-[13.5px] outline-none focus:border-emerald-500 app-border">
            </div>
        </div>
    @endif

    <!-- RIGHT DRAWER (440px desktop / 100dvh mobile) -->
    @if($drawerTask)
        <div class="fixed inset-0 z-50 flex justify-end bg-black/65 backdrop-blur-[1px]" @click.self="$wire.closeDrawer()">
            <aside class="flex h-[100dvh] w-full flex-col border-l shadow-2xl app-surface app-border sm:w-[440px]">
                <div class="flex items-start justify-between gap-3 border-b px-4 py-3 app-border">
                    <div class="min-w-0 flex-1">
                        <div class="mb-1 flex items-center gap-2">
                            <span class="rounded bg-emerald-500/15 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-ok">{{ $drawerTask->phase?->code }}</span>
                            <span class="font-mono text-[10.5px] tabular-nums app-subtle">#{{ $drawerTask->id }}</span>
                        </div>
                        <h3 class="text-[14px] font-semibold leading-snug">{{ $drawerTask->title }}</h3>
                    </div>
                    <button wire:click="closeDrawer" class="flex h-9 w-9 items-center justify-center rounded-md app-muted app-hover" aria-label="Cerrar">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3 border-b px-4 py-2.5 text-[12px] app-border">
                    <div>
                        <label class="block text-[10.5px] app-subtle">Escala</label>
                        <input wire:model="drawerScale" wire:change="saveDrawerMeta" type="text" placeholder="1:50"
                               class="mt-0.5 w-full rounded border bg-transparent px-2 py-1 font-mono tabular-nums outline-none focus:border-emerald-500 app-border">
                    </div>
                    <div>
                        <label class="block text-[10.5px] app-subtle">Prioridad</label>
                        <select wire:model="drawerPriority" wire:change="saveDrawerMeta"
                                class="select-clean mt-0.5 w-full rounded border bg-transparent px-2 py-1 outline-none app-border">
                            @foreach(\App\Models\ProjectTask::PRIORITIES as $pk => $pl)
                                <option value="{{ $pk }}" class="bg-zinc-900">{{ $pl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-1 border-b px-4 py-1.5 text-[12px] app-border">
                    @foreach([
                        'notas' => 'Detalle y Notas',
                        'comentarios' => 'Comentarios ('.$drawerTask->comments->count().')',
                        'fotos' => 'Fotos ('.$drawerTask->attachments->count().')',
                        'logs' => 'Logs',
                    ] as $dtk => $dtl)
                        <button wire:click="$set('drawerTab', '{{ $dtk }}')"
                                class="rounded px-2 py-1 transition {{ $drawerTab === $dtk ? 'bg-emerald-500/15 text-ok font-medium' : 'app-muted app-hover' }}">
                            {{ $dtl }}
                        </button>
                    @endforeach
                </div>

                <div class="flex-1 overflow-y-auto p-4 text-[12.5px]">
                    @if($drawerTab === 'notas')
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-[10.5px] app-subtle">
                                    <span wire:loading wire:target="saveDrawerNotes,drawerNotes" class="text-warn">Guardando…</span>
                                    <span wire:loading.remove wire:target="saveDrawerNotes,drawerNotes">Markdown seguro</span>
                                </span>
                                <button wire:click="$toggle('drawerPreviewMarkdown')" class="text-[11.5px] text-ok hover:underline">
                                    {{ $drawerPreviewMarkdown ? 'Editar' : 'Vista previa' }}
                                </button>
                            </div>
                            @if($drawerPreviewMarkdown)
                                <div class="min-h-[180px] rounded-md p-3 prose-safe app-surface-alt">{!! $drawerNotesHtml ?: '<span class="app-subtle">Sin notas.</span>' !!}</div>
                            @else
                                <textarea wire:model.live.debounce.800ms="drawerNotes" wire:blur="saveDrawerNotes" rows="10"
                                          placeholder="Detalles técnicos, alturas, diámetros, pendientes…"
                                          class="w-full rounded-md border bg-transparent p-3 font-mono text-[12px] outline-none focus:border-emerald-500 app-border"></textarea>
                            @endif
                            <button wire:click="saveDrawerNotes" class="rounded-md bg-emerald-500 px-3 py-1.5 text-[12px] font-semibold text-zinc-950">Guardar nota</button>
                        </div>
                    @endif

                    @if($drawerTab === 'comentarios')
                        <div class="space-y-4">
                            <form wire:submit="addComment" class="space-y-2">
                                <div class="flex items-center gap-2">
                                    <select wire:model="newCommentTag" class="rounded border bg-transparent px-2 py-1 text-[12px] app-border">
                                        @foreach(\App\Models\Comment::TAGS as $ctk => $ctl)
                                            <option value="{{ $ctk }}" class="bg-zinc-900">{{ $ctl }}</option>
                                        @endforeach
                                    </select>
                                    <span class="text-[11px] app-subtle">Etiqueta</span>
                                </div>
                                <textarea wire:model="newCommentBody" rows="3" placeholder="Escribe un comentario o nota de obra…"
                                          class="w-full rounded-md border bg-transparent p-2.5 outline-none focus:border-emerald-500 app-border"></textarea>
                                <button type="submit" class="rounded-md bg-emerald-500 px-3 py-1.5 text-[12px] font-semibold text-zinc-950">Publicar</button>
                            </form>

                            <div class="space-y-2">
                                @forelse($drawerTask->comments as $comment)
                                    <div wire:key="comment-{{ $comment->id }}" class="rounded-md p-3 app-surface-alt">
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5">
                                                <span class="rounded border px-1.5 py-0.5 font-mono text-[9.5px] uppercase app-border text-ok">{{ $comment->tag }}</span>
                                                <span class="font-medium text-[12px]">{{ $comment->user?->name }}</span>
                                                <span class="font-mono text-[10px] app-subtle">{{ $comment->created_at?->diffForHumans() }}</span>
                                            </div>
                                            <div class="flex items-center gap-2 text-[10.5px]">
                                                <button wire:click="startEditComment({{ $comment->id }})" class="app-muted hover:text-ok">Editar</button>
                                                <button wire:click="trashComment({{ $comment->id }})" class="app-muted hover:text-crit">Borrar</button>
                                            </div>
                                        </div>
                                        @if($editingCommentId === $comment->id)
                                            <form wire:submit="saveEditComment" class="mt-2 space-y-1.5">
                                                <textarea wire:model="editingCommentBody" rows="2" class="w-full rounded border bg-transparent p-2 app-border"></textarea>
                                                <div class="flex justify-end gap-1.5">
                                                    <button type="button" wire:click="$set('editingCommentId', null)" class="text-[11px] app-muted">Cancelar</button>
                                                    <button type="submit" class="rounded bg-emerald-500 px-2 py-0.5 text-[11px] font-semibold text-zinc-950">Guardar</button>
                                                </div>
                                            </form>
                                        @else
                                            <p class="whitespace-pre-line text-[12.5px] leading-relaxed">{{ $comment->body }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="app-subtle">Sin comentarios aún.</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    @if($drawerTab === 'fotos')
                        @php
                            $lightboxPayload = $drawerTask->attachments
                                ->filter(fn ($a) => $a->isImage())
                                ->values()
                                ->map(fn ($a) => ['url' => $a->viewUrl(), 'name' => $a->original_name, 'caption' => $a->caption])
                                ->all();
                        @endphp
                        <div class="space-y-4">
                            <div class="rounded-lg border border-dashed p-4 text-center app-border">
                                <p class="text-[12.5px] font-medium">Fotos o PDFs (máx. 10 MB)</p>
                                <p class="mt-0.5 text-[11px] app-subtle">Compresión WebP automática · Pega con <kbd class="font-mono">Ctrl+V</kbd></p>
                                <input wire:model="uploadCaption" type="text" placeholder="Pie de foto opcional…"
                                       class="mt-2.5 w-full rounded border bg-transparent px-2.5 py-1 text-[12px] outline-none app-border">
                                <div class="mt-3 flex flex-wrap justify-center gap-2">
                                    <label class="cursor-pointer rounded-md bg-emerald-500 px-3 py-2 text-[12px] font-semibold text-zinc-950 hover:bg-emerald-400">
                                        Elegir archivo
                                        <input type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="hidden"
                                               @change="handleFileUpload($event.target.files[0])">
                                    </label>
                                    <label class="cursor-pointer rounded-md border px-3 py-2 text-[12px] app-border app-hover">
                                        Cámara
                                        <input type="file" accept="image/*" capture="environment" class="hidden"
                                               @change="handleFileUpload($event.target.files[0])">
                                    </label>
                                </div>

                                <div x-show="uploadStatus" x-cloak class="mt-3 rounded-md p-2 text-left app-surface-alt">
                                    <div class="mb-1 flex justify-between font-mono text-[10.5px]">
                                        <span x-text="uploadStatus"></span>
                                        <span class="tabular-nums" x-text="uploadProgress + '%'"></span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bar-track">
                                        <div class="h-full rounded-full bg-emerald-500 transition-all" :style="`width: ${uploadProgress}%`"></div>
                                    </div>
                                </div>

                                @error('uploadFile') <p class="mt-2 text-[12px] text-crit">{{ $message }}</p> @enderror
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                @forelse($drawerTask->attachments as $att)
                                    <div wire:key="att-{{ $att->id }}" class="overflow-hidden rounded-md border app-border">
                                        @if($att->isImage())
                                            <button type="button" @click="openLightbox(@js($lightboxPayload), {{ $loop->index }})" class="block aspect-video w-full bg-zinc-900">
                                                <img src="{{ $att->viewUrl() }}" alt="{{ $att->original_name }}" class="h-full w-full object-cover">
                                            </button>
                                        @else
                                            <a href="{{ $att->downloadUrl() }}" class="flex aspect-video items-center justify-center bg-zinc-900 font-mono text-[11px] app-muted">PDF</a>
                                        @endif
                                        <div class="space-y-1 p-2">
                                            <input type="text" value="{{ $att->caption }}" placeholder="Pie de foto…"
                                                   wire:change="updateAttachmentCaption({{ $att->id }}, $event.target.value)"
                                                   class="inline-kv-input w-full bg-transparent text-[11px]">
                                            <div class="flex items-center justify-between text-[10.5px] app-subtle">
                                                <span class="font-mono tabular-nums">{{ $att->humanSize() }}</span>
                                                <div class="flex gap-2">
                                                    <a href="{{ $att->downloadUrl() }}" class="hover:text-ok">Bajar</a>
                                                    <button wire:click="trashAttachment({{ $att->id }})" class="hover:text-crit">Borrar</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="col-span-full app-subtle">Sin archivos adjuntos.</p>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    @if($drawerTab === 'logs')
                        <div class="space-y-2">
                            @forelse($drawerLogs as $log)
                                <div class="rounded-md p-2.5 app-surface-alt">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-medium">{{ $log->actionLabel() }}</span>
                                        <span class="font-mono text-[10px] tabular-nums app-subtle">{{ $log->created_at?->format('d/m H:i') }}</span>
                                    </div>
                                    @if($log->old_values || $log->new_values)
                                        <div class="mt-1 break-all font-mono text-[10px] app-muted">
                                            {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }} → {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}
                                        </div>
                                    @endif
                                    @if($log->is_reversible && !$log->revert_entries_exists)
                                        <button wire:click="revertSpecificLog({{ $log->id }})" class="mt-1.5 text-[11px] text-ok hover:underline">Restaurar</button>
                                    @endif
                                </div>
                            @empty
                                <p class="app-subtle">Sin historial para esta tarea.</p>
                            @endforelse
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    @endif

    <!-- Lightbox -->
    <div x-show="lightboxOpen" x-cloak @click.self="lightboxOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/90 p-4">
        <button @click="lightboxOpen = false" class="absolute right-4 top-4 rounded bg-zinc-800 px-3 py-1.5 text-sm text-white">✕</button>
        <button x-show="lightboxItems.length > 1" @click="lightboxIndex = (lightboxIndex - 1 + lightboxItems.length) % lightboxItems.length"
                class="absolute left-4 rounded bg-zinc-800 px-3 py-2 text-white">←</button>
        <div class="max-h-[90vh] max-w-[90vw] text-center">
            <img :src="lightboxItems[lightboxIndex]?.url" class="max-h-[82vh] max-w-full rounded-lg object-contain">
            <div class="mt-2 text-xs text-zinc-300" x-text="lightboxItems[lightboxIndex]?.caption || lightboxItems[lightboxIndex]?.name"></div>
        </div>
        <button x-show="lightboxItems.length > 1" @click="lightboxIndex = (lightboxIndex + 1) % lightboxItems.length"
                class="absolute right-4 rounded bg-zinc-800 px-3 py-2 text-white">→</button>
    </div>
</div>
