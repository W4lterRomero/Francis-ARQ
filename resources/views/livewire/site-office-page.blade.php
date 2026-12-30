<div class="mx-auto max-w-[1200px] space-y-5"
     x-data="{
         uploading: false,
         status: '',
         failed: [],
         over: false,
         async sendSheets(list) {
             const files = Array.from(list).filter((file) => /\.pdf$/i.test(file.name) && !file.name.startsWith('~'));
             if (this.uploading || !files.length) return;
             this.uploading = true;
             this.failed = [];
             let done = 0;
             for (const file of files) {
                 this.status = `Subiendo ${done + this.failed.length + 1} de ${files.length}: ${file.name}`;
                 const saved = await new Promise((resolve) => {
                     setTimeout(() => resolve(false), 60000);
                     $wire.upload('sheetFile', file, () => {
                         $wire.storeSheet(file.webkitRelativePath || file.name).then((ok) => resolve(ok === true), () => resolve(false));
                     }, () => resolve(false));
                 });
                 saved ? done++ : this.failed.push(file.name);
             }
             this.status = `${done} de ${files.length} hojas subidas como borrador.`;
             this.uploading = false;
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <a href="{{ route('projects.show', $project) }}" class="text-[12px] text-brand hover:underline">Volver al control de planos</a>
            <h1 class="truncate text-xl font-semibold tracking-tight">Obra: {{ $project->name }}</h1>
        </div>
        <a href="{{ route('site.show', $project) }}" class="rounded-md px-4 py-2 text-[13px] font-medium bg-brand">Abrir vista de tablet</a>
    </div>

    <section class="rounded-lg p-4 app-surface">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-[15px] font-semibold">Hojas</h2>
            <span class="text-[12.5px] {{ $pendingCount ? 'text-warn' : 'app-muted' }}">{{ $pendingCount ? "{$pendingCount} por aprobar" : 'Nada por aprobar' }}</span>
        </div>

        <div @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; sendSheets($event.dataTransfer.files)"
             :class="over && 'bg-brand-soft'" class="mb-3 flex flex-wrap items-end gap-3 rounded-lg border border-dashed p-4 text-[13px] app-border-strong">
            <label class="block">
                <span class="mb-1 block text-[12px] app-muted">Nivel de estas hojas</span>
                <input type="text" wire:model="level" maxlength="60" class="w-40 rounded-md border bg-transparent px-2.5 py-1.5 app-border-strong">
            </label>
            <label class="cursor-pointer rounded-md px-3 py-2 font-medium bg-brand">Elegir carpeta de hojas
                <input type="file" webkitdirectory class="sr-only" @change="sendSheets($event.target.files); $event.target.value = ''" :disabled="uploading">
            </label>
            <label class="cursor-pointer rounded-md border px-3 py-2 app-border-strong">Elegir PDF
                <input type="file" accept="application/pdf" multiple class="sr-only" @change="sendSheets($event.target.files); $event.target.value = ''" :disabled="uploading">
            </label>
            <p class="basis-full app-muted">También puedes arrastrar aquí los PDF de la carpeta <span class="font-mono">_HOJAS</span>. Si eliges la carpeta y se llama <span class="font-mono">CASA N2_HOJAS</span>, el nivel se toma de ahí.</p>
        </div>
        <p x-show="status" x-text="status" role="status" class="mb-2 text-[13px] font-medium"></p>
        <p x-show="failed.length" x-cloak class="mb-2 text-[13px] text-crit">No se subieron: <span x-text="failed.join(', ')"></span>. Cada PDF puede pesar hasta 10 MB.</p>

        <div class="divide-y app-border">
            @forelse($sheetGroups as $key => $revisions)
                @php
                    $latest = $revisions->first();
                    $approved = $revisions->first(fn ($sheet) => $sheet->approved_at !== null);
                @endphp
                <div wire:key="group-{{ md5($key) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 py-2.5 text-[13px] app-border">
                    <div class="min-w-0 flex-1 basis-64">
                        <a href="{{ route('plan-sheets.show', $latest) }}" target="_blank" class="font-medium hover:underline">{{ $latest->label() }}</a>
                        <span class="app-muted">· {{ $latest->level }}</span>
                    </div>
                    <span class="{{ $approved ? 'text-ok' : 'app-muted' }}">{{ $approved ? "En obra: rev. {$approved->revision}" : 'No se ve en obra' }}</span>
                    @if($latest->approved_at === null)
                        <span class="text-warn">Rev. {{ $latest->revision }} por aprobar</span>
                        <button wire:click="approveSheet({{ $latest->id }})" wire:confirm="¿Aprobar {{ $latest->label() }}, {{ $latest->level }}, rev. {{ $latest->revision }} para usarla en obra?" class="rounded-md px-3 py-1.5 font-medium bg-brand">Aprobar</button>
                        <button wire:click="deleteSheet({{ $latest->id }})" wire:confirm="¿Eliminar este borrador? No se puede recuperar." class="rounded-md px-2 py-1.5 text-crit app-hover">Eliminar</button>
                    @endif
                    @if($approved)
                        <button wire:click="withdrawSheet({{ $approved->id }})" wire:confirm="La hoja dejará de verse en obra. ¿Continuar?" class="rounded-md border px-3 py-1.5 app-border-strong app-hover">Retirar</button>
                    @endif
                </div>
            @empty
                <p class="py-3 text-[13px] app-muted">Todavía no hay hojas. Sube la carpeta que crea ARQINTERNO al publicar.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-lg p-4 app-surface">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-[15px] font-semibold">Partidas</h2>
            <span class="text-[15px] font-semibold tabular-nums">{{ $siteProgress }}% de la obra</span>
        </div>

        @if($items->isEmpty())
            <button wire:click="loadSuggestedItems" class="mb-3 rounded-md px-3 py-2 text-[13px] font-medium bg-brand">Cargar lista sugerida</button>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-[13px]">
                    <thead class="text-[12px] app-muted">
                        <tr><th class="py-1.5 pr-3 font-medium">Partida</th><th class="w-20 pr-3 font-medium">Hoja</th><th class="w-20 pr-3 font-medium">Peso</th><th class="w-24 pr-3 font-medium">Del total</th><th class="w-20 pr-3 font-medium">Avance</th><th class="pr-3 font-medium">Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($items as $item)
                            <tr wire:key="office-item-{{ $item->id }}" class="border-t app-border">
                                <td class="pr-3"><input type="text" value="{{ $item->name }}" aria-label="Nombre" maxlength="120" wire:change="updateItemField({{ $item->id }}, 'name', $event.target.value)" class="w-full rounded bg-transparent px-1.5 py-1.5 inline-edit-cell"></td>
                                <td class="pr-3"><input type="text" value="{{ $item->sheet_code }}" aria-label="Hoja de {{ $item->name }}" maxlength="10" placeholder="—" wire:change="updateItemField({{ $item->id }}, 'sheet_code', $event.target.value)" class="w-full rounded bg-transparent px-1.5 py-1.5 inline-edit-cell"></td>
                                <td class="pr-3"><input type="number" min="0" max="1000" value="{{ $item->weight }}" aria-label="Peso de {{ $item->name }}" wire:change="updateItemField({{ $item->id }}, 'weight', $event.target.value)" class="w-full rounded bg-transparent px-1.5 py-1.5 tabular-nums inline-edit-cell"></td>
                                <td class="pr-3 tabular-nums app-muted">{{ $totalWeight ? round($item->weight / $totalWeight * 100, 1) : 0 }}%</td>
                                <td class="pr-3 font-medium tabular-nums">{{ $item->progress }}%</td>
                                <td class="pr-3 {{ $item->blocked_reason ? 'text-crit' : 'app-muted' }}">{{ $item->blocked_reason ? "Detenida: {$item->blocked_reason}" : ($item->progress === 100 ? 'Terminada' : ($item->progress ? 'En curso' : 'Sin empezar')) }}</td>
                                <td class="text-right"><button wire:click="trashItem({{ $item->id }})" wire:confirm="¿Quitar {{ $item->name }} de esta obra?" class="rounded px-2 py-1 text-crit app-hover">Quitar</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <form wire:submit="addItem" class="mt-3 flex max-w-md gap-2 text-[13px]">
            <input type="text" wire:model="newItemName" maxlength="120" aria-label="Nueva partida" placeholder="Nueva partida" class="min-w-0 flex-1 rounded-md border bg-transparent px-2.5 py-1.5 app-border-strong">
            <button type="submit" class="rounded-md border px-3 py-1.5 app-border-strong app-hover">Agregar</button>
        </form>
    </section>

    <section class="rounded-lg p-4 app-surface">
        <h2 class="mb-3 text-[15px] font-semibold">Fotos de obra</h2>
        @include('livewire.partials.site-photos', ['photos' => $photos])
    </section>
</div>
