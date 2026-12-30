<div class="mx-auto max-w-[1100px] px-4 pb-32 pt-4 sm:px-6"
     x-data="{
         viewer: null,
         sheetTitle: '',
         sheetState: '',
         pages: 1,
         page: 1,
         photoFile: null,
         photoPreview: '',
         photoState: '',
         async openSheet(url, title) {
             this.sheetTitle = title;
             this.sheetState = 'Abriendo plano…';
             this.pages = 1;
             this.page = 1;
             document.body.style.overflow = 'hidden';
             await this.$nextTick();
             try {
                 this.viewer = Alpine.raw(await window.createPlanViewer(this.$refs.sheet));
                 this.pages = await Alpine.raw(this.viewer).open(url);
                 this.sheetState = '';
             } catch (error) {
                 this.sheetState = 'No se pudo abrir el plano. Revisa el internet y vuelve a intentarlo.';
             }
         },
         closeSheet() {
             if (this.viewer) Alpine.raw(this.viewer).destroy();
             this.viewer = null;
             this.sheetTitle = '';
             document.body.style.overflow = '';
         },
         zoom(factor) { if (this.viewer) Alpine.raw(this.viewer).zoomBy(factor); },
         turn(step) {
             this.page = Math.min(this.pages, Math.max(1, this.page + step));
             Alpine.raw(this.viewer).showPage(this.page);
         },
         async takePhoto(event) {
             const file = event.target.files[0];
             event.target.value = '';
             if (!file) return;
             this.clearPhoto();
             this.photoFile = await window.compressImageToWebP(file);
             this.photoPreview = URL.createObjectURL(this.photoFile);
         },
         clearPhoto() {
             if (this.photoPreview) URL.revokeObjectURL(this.photoPreview);
             this.photoFile = null;
             this.photoPreview = '';
             this.photoState = '';
         },
         sendPhoto(itemId) {
             if (this.photoState === 'Subiendo…') return;
             this.photoState = 'Subiendo…';
             let finished = false;
             const finish = (saved) => {
                 if (finished) return;
                 finished = true;
                 clearTimeout(timer);
                 window.removeEventListener('offline', lost);
                 if (saved) return this.clearPhoto();
                 this.photoState = 'No se subió. La foto sigue aquí: cuando haya internet, toca la partida otra vez.';
             };
             const lost = () => { $wire.cancelUpload('photo'); finish(false); };
             const timer = setTimeout(lost, 60000);
             if (!navigator.onLine) return finish(false);
             window.addEventListener('offline', lost);
             $wire.upload('photo', Alpine.raw(this.photoFile), () => {
                 if (finished) return;
                 $wire.savePhoto(itemId).then((saved) => finish(saved === true), () => finish(false));
             }, () => finish(false));
         }
     }"
     @keydown.escape.window="closeSheet()">

    <header class="mb-5 flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="truncate text-2xl font-semibold tracking-tight">{{ $project->name }}</h1>
            <p class="mt-0.5 text-base app-muted">{{ $project->location ?: 'Sin ubicación' }}</p>
        </div>
        <a href="{{ route('site.office', $project) }}" class="flex min-h-12 shrink-0 items-center rounded-lg border px-4 text-base app-border-strong app-muted">Oficina</a>
    </header>

    @if($tab === 'planos')
        @forelse($sheetsByLevel as $levelName => $levelSheets)
            <section class="mb-7" wire:key="level-{{ md5($levelName) }}">
                <h2 class="mb-2.5 text-lg font-semibold">{{ $levelName }}</h2>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($levelSheets as $sheet)
                        <button type="button" wire:key="sheet-{{ $sheet->id }}"
                                @click="openSheet(@js(route('plan-sheets.show', $sheet)), @js($sheet->label().' · '.$sheet->level))"
                                class="flex min-h-20 items-center gap-4 rounded-lg px-4 py-3 text-left app-surface active:opacity-70">
                            <span class="w-9 shrink-0 text-2xl font-semibold tabular-nums text-brand">{{ $sheet->code ?: '—' }}</span>
                            <span class="min-w-0">
                                <span class="block text-lg font-medium leading-snug">{{ $sheet->name }}</span>
                                <span class="block text-sm app-muted">Rev. {{ $sheet->revision }}, aprobada {{ $sheet->approved_at->format('d/m/Y') }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-lg p-6 text-lg app-surface">
                <p class="font-medium">Todavía no hay planos aprobados para esta obra.</p>
                <a href="{{ route('site.office', $project) }}" class="mt-3 inline-flex min-h-12 items-center text-brand underline">Subir y aprobar hojas</a>
            </div>
        @endforelse
    @endif

    @if($tab === 'avance')
        <section class="mb-5">
            <div class="mb-2 flex items-baseline justify-between">
                <h2 class="text-lg font-semibold">Avance de la obra</h2>
                <span class="text-3xl font-semibold tabular-nums">{{ $siteProgress }}%</span>
            </div>
            <div class="h-3 overflow-hidden rounded-full bar-track">
                <div class="h-full rounded-full" style="width: {{ $siteProgress }}%; background-color: var(--emerald);"></div>
            </div>
        </section>

        <div class="space-y-3">
            @forelse($items as $item)
                <article wire:key="item-{{ $item->id }}" class="rounded-lg p-4 app-surface"
                         x-data="{ blocking: false, reason: @js($item->blocked_reason ?? '') }">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <h3 class="text-lg font-medium">{{ $item->name }}</h3>
                        <div class="flex items-center gap-2">
                            @foreach($item->sheet_code ? ($sheetsByCode[$item->sheet_code] ?? []) : [] as $sheet)
                                <button type="button" wire:key="item-{{ $item->id }}-sheet-{{ $sheet->id }}"
                                        @click="openSheet(@js(route('plan-sheets.show', $sheet)), @js($sheet->label().' · '.$sheet->level))"
                                        class="min-h-12 rounded-lg px-3 text-base text-brand underline">Plano {{ $sheet->code }}, {{ $sheet->level }}</button>
                            @endforeach
                            <button type="button" @click="blocking = !blocking" :aria-expanded="blocking"
                                    class="min-h-12 rounded-lg px-3 text-base {{ $item->blocked_reason ? 'font-semibold text-crit' : 'app-muted underline' }}">
                                {{ $item->blocked_reason ? 'Detenida' : 'Marcar detenida' }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-5 gap-2" role="group" aria-label="Avance de {{ $item->name }}">
                        @foreach(\App\Models\SiteItem::PROGRESS_STEPS as $step)
                            <button type="button" wire:click="setProgress({{ $item->id }}, {{ $step }})" wire:loading.attr="disabled"
                                    aria-pressed="{{ $item->progress === $step ? 'true' : 'false' }}"
                                    class="min-h-14 rounded-lg border text-lg font-semibold tabular-nums {{ $item->progress === $step ? 'border-transparent text-white' : 'app-border-strong' }}"
                                    @style(['background-color: var(--emerald-text)' => $item->progress === $step])>{{ $step }}%</button>
                        @endforeach
                    </div>

                    @if($item->blocked_reason)
                        <p class="mt-3 text-base text-crit" x-show="!blocking">{{ $item->blocked_reason }}</p>
                    @endif
                    <form x-show="blocking" x-cloak class="mt-3 flex flex-wrap gap-2"
                          @submit.prevent="$wire.setBlocked({{ $item->id }}, reason).then(() => blocking = false)">
                        <input type="text" x-model="reason" maxlength="250" aria-label="Motivo" placeholder="¿Por qué está detenida?"
                               class="min-h-12 min-w-0 flex-1 rounded-lg border bg-transparent px-3 text-base app-border-strong">
                        <button type="submit" class="min-h-12 rounded-lg px-5 text-base font-medium bg-brand">Guardar</button>
                        @if($item->blocked_reason)
                            <button type="button" @click="reason = ''; $wire.setBlocked({{ $item->id }}, '').then(() => blocking = false)"
                                    class="min-h-12 rounded-lg border px-4 text-base app-border-strong">Ya no está detenida</button>
                        @endif
                    </form>
                </article>
            @empty
                <div class="rounded-lg p-6 text-lg app-surface">
                    <p class="font-medium">Esta obra todavía no tiene partidas.</p>
                    <a href="{{ route('site.office', $project) }}" class="mt-3 inline-flex min-h-12 items-center text-brand underline">Agregar partidas</a>
                </div>
            @endforelse
        </div>
    @endif

    @if($tab === 'foto')
        <div x-show="!photoFile" class="mb-7 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="flex min-h-24 cursor-pointer items-center justify-center rounded-lg text-xl font-semibold bg-brand">
                Tomar foto
                <input type="file" accept="image/*" capture="environment" class="sr-only" @change="takePhoto($event)">
            </label>
            <label class="flex min-h-24 cursor-pointer items-center justify-center rounded-lg text-xl font-medium app-surface">
                Elegir de la tablet
                <input type="file" accept="image/*" class="sr-only" @change="takePhoto($event)">
            </label>
        </div>

        <section x-show="photoFile" x-cloak class="mb-7">
            <img :src="photoPreview" alt="Foto por guardar" class="mb-4 max-h-[42vh] w-full rounded-lg object-contain" style="background-color: var(--panel-alt);">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">¿De qué partida es?</h2>
                <button type="button" @click="clearPhoto()" class="min-h-12 px-3 text-base text-crit underline">Descartar foto</button>
            </div>
            <p x-show="photoState" x-text="photoState" role="status" class="mb-3 text-base font-medium"></p>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
                @foreach($items as $item)
                    <button type="button" wire:key="photo-item-{{ $item->id }}" @click="sendPhoto({{ $item->id }})" :disabled="photoState === 'Subiendo…'"
                            class="min-h-16 rounded-lg px-3 text-lg font-medium app-surface disabled:opacity-50">{{ $item->name }}</button>
                @endforeach
            </div>
            @if($items->isEmpty())
                <p class="text-base">Primero agrega partidas en <a href="{{ route('site.office', $project) }}" class="text-brand underline">Oficina</a>.</p>
            @endif
        </section>

        <h2 class="mb-2.5 text-lg font-semibold">Últimas fotos</h2>
        @include('livewire.partials.site-photos', ['photos' => $photos])
    @endif

    <nav class="fixed inset-x-0 bottom-0 z-40 border-t app-border-strong" style="background-color: var(--panel); padding-bottom: env(safe-area-inset-bottom);" aria-label="Secciones de obra">
        <div class="mx-auto grid max-w-[1100px] grid-cols-3">
            @foreach(['planos' => 'Planos', 'avance' => 'Avance', 'foto' => 'Foto'] as $key => $label)
                <button type="button" wire:click="$set('tab', '{{ $key }}')" @if($tab === $key) aria-current="page" @endif
                        class="min-h-20 text-xl {{ $tab === $key ? 'font-semibold bg-brand' : 'font-medium app-muted' }}">{{ $label }}</button>
            @endforeach
        </div>
    </nav>

    <div wire:ignore>
        <div x-show="sheetTitle" x-cloak role="dialog" aria-modal="true" :aria-label="sheetTitle" class="fixed inset-0 z-[60] flex flex-col" style="background-color: var(--panel-alt);">
            <div class="flex min-h-16 items-center gap-2 border-b px-3 app-border-strong" style="background-color: var(--panel);">
                <button type="button" @click="closeSheet()" class="min-h-12 rounded-lg px-4 text-lg font-semibold bg-brand">Cerrar</button>
                <span x-text="sheetTitle" class="min-w-0 flex-1 truncate text-lg font-medium"></span>
                <template x-if="pages > 1">
                    <span class="flex items-center gap-1 text-base">
                        <button type="button" @click="turn(-1)" aria-label="Página anterior" class="h-12 w-12 rounded-lg border text-xl app-border-strong">‹</button>
                        <span class="tabular-nums" x-text="`${page} de ${pages}`"></span>
                        <button type="button" @click="turn(1)" aria-label="Página siguiente" class="h-12 w-12 rounded-lg border text-xl app-border-strong">›</button>
                    </span>
                </template>
                <button type="button" @click="zoom(1 / 1.6)" aria-label="Alejar" class="h-12 w-12 rounded-lg border text-2xl app-border-strong">−</button>
                <button type="button" @click="zoom(1.6)" aria-label="Acercar" class="h-12 w-12 rounded-lg border text-2xl app-border-strong">+</button>
            </div>
            <div class="relative min-h-0 flex-1">
                <div x-ref="sheet" class="absolute inset-0 overflow-auto overscroll-contain" style="touch-action: pan-x pan-y;"></div>
                <p x-show="sheetState" x-text="sheetState" role="status" class="absolute inset-x-6 top-1/3 text-center text-lg font-medium"></p>
            </div>
        </div>
    </div>
</div>
