<div class="mx-auto max-w-[1200px] space-y-5"
     x-data="{
         uploading: false,
         status: '',
         failed: [],
         over: false,
         folder: null,
         folderState: 'none',
         supported: false,
         timer: null,
         async init() {
             this.supported = window.arqinterno.FolderSync.supported;
             if (!this.supported) return;
             this.folder = Alpine.raw(new window.arqinterno.FolderSync({{ $project->id }}));
             this.folderState = await Alpine.raw(this.folder).restore();
             this.timer = setInterval(() => this.syncFolder(), 20000);
             this.syncFolder();
         },
         destroy() { clearInterval(this.timer); },
         async connectFolder() {
             try {
                 await Alpine.raw(this.folder).choose();
             } catch (error) {
                 return;
             }
             this.folderState = 'granted';
             this.syncFolder();
         },
         async reconnectFolder() {
             if (await Alpine.raw(this.folder).reconnect()) {
                 this.folderState = 'granted';
                 this.syncFolder();
             }
         },
         async forgetFolder() { await Alpine.raw(this.folder).forget(); this.folderState = 'none'; this.status = ''; },
         async syncFolder() {
             if (this.folderState !== 'granted' || this.uploading || document.hidden) return;
             try {
                 await this.send(await Alpine.raw(this.folder).scan());
             } catch (error) {
                 this.folderState = await Alpine.raw(this.folder).restore().catch(() => 'none');
                 this.status = 'No pude leer la carpeta. Si la moviste, conéctala otra vez.';
             }
         },
         sendSheets(list) {
             const files = Array.from(list)
                 .map((file) => ({ path: file.webkitRelativePath || file.name, modified: file.lastModified, file }))
                 .filter(({ path, file }) => !file.name.startsWith('~') && /\.pdf$/i.test(path));
             return this.send(files);
         },
         async send(files) {
             if (this.uploading || !files.length) return;
             this.uploading = true;
             try {
                 const changed = new Set(await $wire.changedFiles(files.map(({ path, modified }) => ({ path, modified }))));
                 const pending = files.filter(({ path }) => changed.has(path));
                 this.failed = [];
                 let done = 0;
                 for (const item of pending) {
                     this.status = `Enviando ${done + this.failed.length + 1} de ${pending.length}: ${item.file.name}`;
                     (await this.sendOne(item)) ? done++ : this.failed.push(item.file.name);
                 }
                 const time = new Date().toLocaleTimeString('es', { hour: '2-digit', minute: '2-digit' });
                 this.status = pending.length ? `${done} de ${pending.length} hojas nuevas recibidas a las ${time}.` : `Todo al día, revisado a las ${time}.`;
             } finally {
                 this.uploading = false;
             }
         },
         async sendOne({ path, modified, file }) {
             return new Promise((resolve) => {
                 setTimeout(() => resolve(false), 60000);
                 $wire.upload('sheetFile', file, () => {
                     $wire.storeSheet(path, modified).then((ok) => resolve(ok === true), () => resolve(false));
                 }, () => resolve(false));
             });
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <a href="{{ route('projects.show', $project) }}" class="text-[12px] text-brand hover:underline">Volver al control de planos</a>
            <h1 class="truncate text-xl font-semibold tracking-tight">Obra: {{ $project->name }}</h1>
        </div>
        <div class="flex gap-2 text-[13px]">
            <a href="{{ route('site.report', $project) }}" target="_blank" class="rounded-md border px-4 py-2 app-border-strong app-hover">Reporte de hoy</a>
            <a href="{{ route('site.show', $project) }}" class="rounded-md px-4 py-2 font-medium bg-brand">Abrir vista de tablet</a>
        </div>
    </div>

    <section class="rounded-lg p-4 app-surface">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-[15px] font-semibold">Hojas</h2>
            <span class="text-[12.5px] {{ $pendingCount ? 'text-warn' : 'app-muted' }}">{{ $pendingCount ? "{$pendingCount} por aprobar" : 'Nada por aprobar' }}</span>
        </div>

        <div class="mb-3 flex flex-wrap items-center gap-3 text-[13px]" wire:ignore>
            <template x-if="supported && folderState === 'none'">
                <button type="button" @click="connectFolder()" class="rounded-md px-3 py-2 font-medium bg-brand">Conectar la carpeta de la casa</button>
            </template>
            <template x-if="folderState === 'prompt' || folderState === 'denied'">
                <button type="button" @click="reconnectFolder()" class="rounded-md px-3 py-2 font-medium bg-brand">Volver a conectar la carpeta</button>
            </template>
            <template x-if="folderState === 'granted'">
                <span class="flex items-center gap-3"><span class="font-medium text-ok">Carpeta conectada</span><button type="button" @click="forgetFolder()" class="underline app-muted">Desconectar</button></span>
            </template>
            <span class="app-muted" x-text="supported ? 'Mientras esta página esté abierta, cada vez que publiques en ARQINTERNO las hojas llegan solas.' : 'Para conectar la carpeta abre esta página en Chrome o Edge, en la computadora.'"></span>
        </div>

        <details class="mb-3 text-[13px]">
            <summary class="cursor-pointer app-muted">Subir archivos a mano</summary>
            <div @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; sendSheets($event.dataTransfer.files)"
                 :class="over && 'bg-brand-soft'" class="mt-2 flex flex-wrap items-end gap-3 rounded-lg border border-dashed p-4 app-border-strong">
                <label class="block">
                    <span class="mb-1 block text-[12px] app-muted">Nivel, si el nombre no lo dice</span>
                    <input type="text" wire:model="level" maxlength="60" class="w-40 rounded-md border bg-transparent px-2.5 py-1.5 app-border-strong">
                </label>
                <label class="cursor-pointer rounded-md border px-3 py-2 app-border-strong">Elegir carpeta
                    <input type="file" webkitdirectory class="sr-only" @change="sendSheets($event.target.files); $event.target.value = ''" :disabled="uploading">
                </label>
                <label class="cursor-pointer rounded-md border px-3 py-2 app-border-strong">Elegir PDF
                    <input type="file" accept="application/pdf" multiple class="sr-only" @change="sendSheets($event.target.files); $event.target.value = ''" :disabled="uploading">
                </label>
                <p class="basis-full app-muted">También puedes arrastrarlos aquí.</p>
            </div>
        </details>
        <p x-show="status" x-text="status" role="status" class="mb-2 text-[13px] font-medium"></p>
        <p x-show="failed.length" x-cloak class="mb-2 text-[13px] text-crit">No se recibieron: <span x-text="failed.join(', ')"></span>. Cada PDF puede pesar hasta 10 MB.</p>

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
                <p class="py-3 text-[13px] app-muted">Todavía no hay hojas. Llegan cuando publicas en ARQINTERNO con la carpeta conectada.</p>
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

    <section class="rounded-lg p-4 text-[13px] app-surface">
        <h2 class="mb-1 text-[15px] font-semibold">Página para el cliente</h2>
        <p class="mb-3 app-muted">Muestra solo el avance y las fotos de las partidas. No muestra planos, puntos marcados ni motivos de atraso.</p>
        @if($project->client_token)
            <div class="flex flex-wrap items-center gap-2">
                <input type="text" readonly value="{{ route('client.show', $project->client_token) }}" aria-label="Enlace para el cliente" @focus="$event.target.select()" class="min-w-0 flex-1 basis-72 rounded-md border bg-transparent px-2.5 py-1.5 app-border-strong">
                <a href="{{ route('client.show', $project->client_token) }}" target="_blank" class="rounded-md border px-3 py-1.5 app-border-strong app-hover">Ver</a>
                <button wire:click="removeClientLink" wire:confirm="El cliente ya no podrá abrir este enlace. ¿Continuar?" class="rounded-md px-3 py-1.5 text-crit app-hover">Desactivar</button>
            </div>
            <p class="mt-2 app-muted">Cualquiera que tenga este enlace puede ver la página.</p>
        @else
            <button wire:click="createClientLink" class="rounded-md px-3 py-2 font-medium bg-brand">Crear enlace para el cliente</button>
        @endif
    </section>
</div>
