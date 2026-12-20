<div class="mx-auto max-w-6xl space-y-5">
    <div>
        <h1 class="text-[19px] font-semibold tracking-tight">Estándares CAD (True Color RGB)</h1>
        <p class="text-[12.5px] app-muted">Catálogo editable de códigos RGB usados en planos. Haz clic en cualquier código para copiarlo.</p>
    </div>

    <!-- Form (Uso técnico before submit button, neutral default swatch) -->
    <form wire:submit="save" class="space-y-3 rounded-lg p-4 text-[12px] app-surface">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label class="mb-1 block text-[11px] font-medium app-muted">Nombre *</label>
                <input wire:model="name" type="text" required placeholder="Ej. Rojo estructural"
                       class="h-9 w-full rounded-md border bg-transparent px-2.5 outline-none focus:border-emerald-500 app-border">
            </div>
            <div class="md:col-span-3">
                <label class="mb-1 block text-[11px] font-medium app-muted">Código RGB *</label>
                <div class="flex items-center gap-2">
                    <span class="h-9 w-9 shrink-0 rounded-md border app-border" style="background-color: {{ $hex_preview }}" title="Vista previa: {{ $hex_preview }}"></span>
                    <input wire:model.live.debounce.150ms="rgb_code" type="text" required placeholder="165,0,0"
                           class="h-9 w-full rounded-md border bg-transparent px-2.5 font-mono outline-none focus:border-emerald-500 app-border">
                </div>
            </div>
            <div class="md:col-span-5">
                <label class="mb-1 block text-[11px] font-medium app-muted">Fases asociadas (separadas por coma)</label>
                <input wire:model="applies_to" type="text" placeholder="FUNDACIONES, ACOTACIONES"
                       class="h-9 w-full rounded-md border bg-transparent px-2.5 font-mono outline-none focus:border-emerald-500 app-border">
            </div>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label class="mb-1 block text-[11px] font-medium app-muted">Uso técnico</label>
                <input wire:model="usage_notes" type="text" placeholder="Descripción de dónde aplicar este True Color…"
                       class="h-9 w-full rounded-md border bg-transparent px-2.5 outline-none focus:border-emerald-500 app-border">
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if($editingId)
                    <button type="button" wire:click="resetForm" class="h-9 rounded-md border px-3 app-border app-muted app-hover">Cancelar</button>
                @endif
                <button type="submit" class="bg-brand h-9 rounded-md px-4 font-medium tracking-wide transition">
                    {{ $editingId ? 'Guardar cambios' : 'Agregar color' }}
                </button>
            </div>
        </div>
    </form>

    <!-- Catalog Grid -->
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
        @foreach($standards as $std)
            <div wire:key="cad-{{ $std->id }}" class="flex flex-col justify-between gap-3 rounded-lg p-4 app-surface">
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <span class="h-9 w-9 shrink-0 rounded-md ring-1 ring-inset ring-white/15" style="background-color: {{ $std->hex_preview }}"></span>
                            <div>
                                <div class="text-[13.5px] font-semibold leading-tight">{{ $std->name }}</div>
                                <button type="button" @click="window.copyRgbCode('{{ $std->rgb_code }}')"
                                        title="Copiar código RGB"
                                        class="mt-0.5 font-mono text-[11.5px] tabular-nums text-ok hover:underline">
                                    {{ $std->rgb_code }} · {{ $std->hex_preview }}
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center gap-0.5">
                            <button wire:click="edit({{ $std->id }})" title="Editar" class="rounded p-1.5 app-muted hover:text-ok app-hover">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </button>
                            <button wire:click="trash({{ $std->id }})" wire:confirm="¿Enviar este estándar CAD a la papelera?" title="Papelera" class="rounded p-1.5 app-muted hover:text-crit app-hover">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                            </button>
                        </div>
                    </div>
                    <p class="text-[12.5px] leading-relaxed app-muted">{{ $std->usage_notes ?: 'Sin descripción técnica.' }}</p>
                </div>

                @if(!empty($std->applies_to_phases))
                    <div class="flex flex-wrap gap-1.5 border-t pt-2.5 app-border">
                        @foreach($std->applies_to_phases as $ph)
                            <span class="rounded border px-1.5 py-0.5 font-mono text-[10px] font-medium app-border app-text opacity-85" style="background-color: var(--hover);">{{ $ph }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
