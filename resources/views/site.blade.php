@extends('layouts.site')

@section('content')
@php
    $tabs = ['planos' => 'Planos', 'avance' => 'Avance', 'foto' => 'Foto', 'puntos' => 'Puntos'];
@endphp
<div class="min-h-dvh p-2 lg:p-3" x-data="sitePanel({{ $project->id }})" @keydown.escape.window="closeSheet()">
<div class="border app-border-strong lg:grid lg:min-h-[calc(100dvh-1.5rem)] lg:grid-cols-[minmax(0,1fr)_300px]">
    {{-- Title block --}}
    <aside class="flex flex-col border-b app-border-strong lg:sticky lg:top-3 lg:order-2 lg:h-[calc(100dvh-1.625rem)] lg:border-b-0 lg:border-l">
        <x-office-logo class="order-first py-4 text-[14px] lg:order-3 lg:py-6" />

        <div class="grid grid-cols-2 text-[15px] leading-snug lg:order-1 lg:block">
            <div class="flex items-start justify-between gap-3 px-4 py-2.5 lamina-row"><p><b>Proyecto:</b> {{ $project->name }}</p><a href="{{ route('site.office', $project) }}" class="-my-2.5 flex min-h-12 items-center underline">Oficina</a></div>
            <p class="px-4 py-2.5 lamina-row"><b>Ubicación:</b> {{ $project->location ?: 'Sin ubicación' }}</p>
            <p class="hidden px-4 py-2.5 lamina-row lg:block"><b>Contenido:</b> <span x-text="tabName">Planos aprobados</span></p>
            <div role="status" data-sync class="col-span-2 px-4 py-2.5 lamina-row">
                <b>Respaldo:</b> <span x-text="status" :style="waiting && 'color: var(--pending); font-weight: 700'">Revisando…</span>
                <a x-show="['session', 'other-user'].includes(state)" x-cloak href="{{ route('login') }}" class="inline-flex min-h-12 items-center font-bold underline">Entrar</a>
            </div>
            <p x-show="view.sheets.length" x-cloak class="col-span-2 px-4 py-2.5 lamina-row"><b>Sin internet:</b> <span x-text="savedSheets === view.sheets.length ? `listo, ${savedSheets} planos guardados.` : `guardando planos, ${savedSheets} de ${view.sheets.length}. No cierres todavía.`"></span></p>
        </div>

        <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t app-border-strong lg:static lg:order-2 lg:mt-auto lg:grid-cols-1" style="background-color: var(--panel); padding-bottom: env(safe-area-inset-bottom);" aria-label="Secciones de obra">
            @foreach($tabs as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'; window.scrollTo(0, 0)" :aria-current="tab === '{{ $key }}' && 'page'" class="min-h-18 text-xl lg:min-h-15 lg:border-b lg:px-4 lg:text-left lg:border-[var(--border)]"
                        :class="tab === '{{ $key }}' && 'bg-brand font-bold'">{{ $label }}@if($key === 'puntos') <span x-show="openPins.length" x-cloak class="tabular-nums" x-text="`(${openPins.length})`"></span>@endif</button>
            @endforeach
        </nav>

        <div class="hidden grid-cols-[112px_1fr] lg:order-4 lg:grid">
            <div class="grid place-items-center py-4" style="border-right: 1.5px dotted #8a8a8a"><span class="h-20 w-20 quarters" :style="`--done: ${progress}%`"></span></div>
            <div class="px-3 py-3"><span class="text-[13px]">AVANCE:</span><span class="block text-[44px] leading-tight tracking-tight" x-text="`${Math.round(progress)}%`">0%</span></div>
        </div>
    </aside>

    <main class="min-w-0 px-4 pb-32 pt-5 lg:order-1 lg:px-7 lg:pb-8">
    <template x-if="refused.length">
        <section class="mb-5 rounded-lg p-4 text-base app-surface">
            <h2 class="font-semibold text-crit">El servidor no aceptó estos cambios</h2>
            <template x-for="change in refused" :key="change.seq">
                <p class="flex flex-wrap items-center justify-between gap-2"><span x-text="change.label"></span><button type="button" @click="discardRefused(change.seq)" class="min-h-12 px-2 text-crit underline">Descartar</button></p>
            </template>
        </section>
    </template>

    <p x-show="!ready && !['checking', 'sending'].includes(state)" x-cloak class="rounded-lg p-6 text-lg app-surface">Esta obra todavía no está guardada en la tablet. Ábrela una vez con internet.</p>

    <div x-show="ready && tab === 'planos'" x-cloak>
        <template x-for="level in levels" :key="level.name">
            <section class="mb-10">
                <div class="lamina-title"><h2 class="pl-2 text-2xl uppercase" x-text="level.name"></h2><span class="text-sm" x-text="level.sheets.length === 1 ? '1 plano' : `${level.sheets.length} planos`"></span></div>
                <div class="mt-5">
                    <template x-for="sheet in level.sheets" :key="sheet.id">
                        <button type="button" @click="openSheet(sheet)" class="flex min-h-20 w-full items-center gap-5 py-2 text-left lamina-row active:bg-[var(--hover)]">
                            <span class="w-16 shrink-0 text-[42px] leading-none tracking-tight" x-text="sheet.code || '—'"></span>
                            <span class="min-w-0">
                                <span class="block text-xl uppercase leading-snug" x-text="sheet.name"></span>
                                <span class="block text-sm app-muted" x-text="`Rev. ${sheet.revision}, aprobada ${sheet.approved}`"></span>
                            </span>
                        </button>
                    </template>
                </div>
            </section>
        </template>
        <div x-show="!view.sheets.length" class="rounded-lg p-6 text-lg app-surface">
            <p class="font-medium">Todavía no hay planos aprobados para esta obra.</p>
            <a href="{{ route('site.office', $project) }}" class="mt-3 inline-flex min-h-12 items-center text-brand underline">Aprobar hojas en Oficina</a>
        </div>
    </div>

    <div x-show="ready && tab === 'avance'" x-cloak>
        <div class="lamina-title"><h2 class="pl-2 text-2xl uppercase">Avance de obra</h2><span class="text-2xl" x-text="`${progress}%`"></span></div>
        <div class="mt-5">
            <template x-for="item in view.items" :key="item.id">
                <article class="py-4 lamina-row" x-data="{ blocking: false, reason: '' }">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <h3 class="flex items-center gap-3 text-xl"><span class="h-9 w-9 quarters" :style="`--done: ${item.progress}%`"></span><span x-text="item.name"></span></h3>
                        <div class="flex items-center gap-2">
                            <template x-for="sheet in view.sheets.filter((candidate) => item.sheet_code && candidate.code === item.sheet_code)" :key="sheet.id">
                                <button type="button" @click="openSheet(sheet)" class="min-h-12 rounded-lg px-3 text-base text-brand underline" x-text="`Plano ${sheet.code}, ${sheet.level}`"></button>
                            </template>
                            <button type="button" @click="blocking = !blocking; reason = item.blocked_reason ?? ''" :aria-expanded="blocking" class="min-h-12 rounded-lg px-3 text-base"
                                    :class="item.blocked_reason ? 'font-semibold text-crit' : 'app-muted underline'" x-text="item.blocked_reason ? 'Detenida' : 'Marcar detenida'"></button>
                        </div>
                    </div>
                    <div class="grid grid-cols-5 gap-2" role="group" :aria-label="`Avance de ${item.name}`">
                        @foreach(\App\Models\SiteItem::PROGRESS_STEPS as $step)
                            <button type="button" @click="item.progress !== {{ $step }} && record('progress', { item_id: item.id, progress: {{ $step }} })" :aria-pressed="item.progress === {{ $step }}"
                                    class="min-h-14 border text-lg tabular-nums app-border-strong" :class="item.progress === {{ $step }} ? 'bg-brand' : ''">{{ $step }}%</button>
                        @endforeach
                    </div>
                    <p class="mt-3 text-base text-crit" x-show="item.blocked_reason && !blocking" x-text="item.blocked_reason"></p>
                    <form x-show="blocking" class="mt-3 flex flex-wrap gap-2" @submit.prevent="record('blocked', { item_id: item.id, reason: reason.trim() }).then((saved) => blocking = !saved)">
                        <input type="text" x-model="reason" maxlength="250" aria-label="Motivo" placeholder="¿Por qué está detenida?" class="min-h-12 min-w-0 flex-1 rounded-lg border bg-transparent px-3 text-base app-border-strong">
                        <button type="submit" class="min-h-12 rounded-lg px-5 text-base font-medium bg-brand">Guardar</button>
                        <button type="button" x-show="item.blocked_reason" @click="record('blocked', { item_id: item.id, reason: '' }).then((saved) => blocking = !saved)" class="min-h-12 rounded-lg border px-4 text-base app-border-strong">Ya no está detenida</button>
                    </form>
                </article>
            </template>
            <div x-show="!view.items.length" class="rounded-lg p-6 text-lg app-surface">
                <p class="font-medium">Esta obra todavía no tiene partidas.</p>
                <a href="{{ route('site.office', $project) }}" class="mt-3 inline-flex min-h-12 items-center text-brand underline">Agregar partidas en Oficina</a>
            </div>
        </div>
    </div>

    <div x-show="ready && tab === 'foto'" x-cloak>
        <div x-show="!photoFile" class="mb-7 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label class="flex min-h-24 cursor-pointer items-center justify-center rounded-lg text-xl font-semibold bg-brand">
                Tomar foto
                <input type="file" accept="image/*" capture="environment" class="sr-only" @change="takePhoto($event)">
            </label>
            <label class="flex min-h-24 cursor-pointer items-center justify-center rounded-lg border text-xl app-border-strong">
                Elegir de la tablet
                <input type="file" accept="image/*" class="sr-only" @change="takePhoto($event)">
            </label>
        </div>

        <section x-show="photoFile" class="mb-7">
            <img :src="photoPreview" alt="Foto por guardar" class="mb-4 max-h-[42vh] w-full rounded-lg object-contain" style="background-color: var(--panel-alt);">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">¿De qué partida es?</h2>
                <button type="button" @click="clearPhoto()" class="min-h-12 px-3 text-base text-crit underline">Descartar foto</button>
            </div>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
                <template x-for="item in view.items" :key="item.id">
                    <button type="button" @click="savePhoto(item)" class="min-h-16 rounded-lg px-3 text-lg font-medium app-surface" x-text="item.name"></button>
                </template>
            </div>
            <p x-show="!view.items.length" class="text-base">Primero agrega partidas en Oficina.</p>
        </section>

        <div class="mb-7 lamina-title"><h2 class="pl-2 text-2xl uppercase">Últimas fotos</h2></div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <template x-for="photo in view.photos" :key="photo.url">
                <a :href="photo.url" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg app-surface">
                    <img :src="photo.url" :alt="`Foto de ${photo.label}`" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    <span class="block px-3 py-2"><span class="block truncate text-base font-medium" x-text="photo.label"></span><span class="block text-sm app-muted" x-text="photo.detail"></span></span>
                </a>
            </template>
        </div>
        <p x-show="!view.photos.length" class="text-base app-muted">Todavía no hay fotos de esta obra.</p>
        <p x-show="view.photos.length && state === 'offline'" class="mt-3 text-base app-muted">Las fotos ya respaldadas se ven cuando hay internet.</p>
    </div>

    <div x-show="ready && tab === 'puntos'" x-cloak class="space-y-2">
        <div class="mb-7 lamina-title"><h2 class="pl-2 text-2xl uppercase">Puntos abiertos</h2></div>
        <template x-for="open in openPins" :key="open.uuid">
            <button type="button" @click="openSheet(sheetFor(open), open.uuid)" :disabled="!sheetFor(open)" class="block min-h-16 w-full py-3 text-left lamina-row">
                <span class="block text-lg font-medium" x-text="open.body"></span>
                <span class="block text-sm app-muted" x-text="(sheetFor(open) ? sheetTitle(sheetFor(open)) : 'Hoja retirada de obra') + (open.responsible ? `. Responsable: ${open.responsible}` : '')"></span>
            </button>
        </template>
        <p x-show="!openPins.length" class="text-base app-muted">No hay puntos abiertos. Para marcar uno, abre un plano y toca "Marcar punto".</p>
    </div>

    </main>
</div>

    <div>
        <div x-show="opened" x-cloak role="dialog" aria-modal="true" :aria-label="sheetTitle(opened)" class="fixed inset-0 z-[60] flex flex-col" style="background-color: var(--panel-alt);">
            <div class="flex min-h-16 items-center gap-2 border-b px-3 app-border-strong" style="background-color: var(--panel);">
                <button type="button" @click="closeSheet()" class="min-h-12 rounded-lg px-4 text-lg font-semibold bg-brand">Cerrar</button>
                <span x-text="opened?.code" class="px-2 text-4xl tracking-tight"></span>
                <span class="min-w-0 flex-1 truncate text-lg uppercase" x-text="opened && `${opened.name} · ${opened.level}`"></span>
                <template x-if="pages > 1">
                    <span class="flex items-center gap-1 text-base">
                        <button type="button" @click="turn(-1)" aria-label="Página anterior" class="h-12 w-12 rounded-lg border text-xl app-border-strong">‹</button>
                        <span class="tabular-nums" x-text="`${page} de ${pages}`"></span>
                        <button type="button" @click="turn(1)" aria-label="Página siguiente" class="h-12 w-12 rounded-lg border text-xl app-border-strong">›</button>
                    </span>
                </template>
                <button type="button" @click="marking ? stopMarking() : startMarking()" :aria-pressed="marking" class="min-h-12 rounded-lg border px-4 text-base font-medium app-border-strong" :class="marking && 'bg-brand-soft'" x-text="marking ? 'Cancelar punto' : 'Marcar punto'"></button>
                <button type="button" @click="zoom(1 / 1.6)" aria-label="Alejar" class="h-12 w-12 rounded-lg border text-2xl app-border-strong">−</button>
                <button type="button" @click="zoom(1.6)" aria-label="Acercar" class="h-12 w-12 rounded-lg border text-2xl app-border-strong">+</button>
            </div>
            <p x-show="marking && !spot" class="bg-brand-soft px-4 py-2 text-center text-base font-medium">Toca el lugar en el plano</p>
            <div class="relative min-h-0 flex-1">
                <div x-ref="sheet" class="absolute inset-0 overflow-auto overscroll-contain" style="touch-action: pan-x pan-y;"></div>
                <p x-show="sheetState" x-text="sheetState" role="status" class="absolute inset-x-6 top-1/3 text-center text-lg font-medium"></p>
            </div>
            <form x-show="spot" @submit.prevent="savePin()" class="flex flex-wrap gap-2 border-t p-3 app-border-strong" style="background-color: var(--panel);">
                <input type="text" x-model="pinText" required maxlength="1000" aria-label="Qué pasa aquí" placeholder="¿Qué pasa aquí?" class="min-h-12 min-w-0 flex-[2] basis-64 rounded-lg border bg-transparent px-3 text-base app-border-strong">
                <input type="text" x-model="pinResponsible" maxlength="120" aria-label="Responsable" placeholder="Responsable (opcional)" class="min-h-12 min-w-0 flex-1 basis-44 rounded-lg border bg-transparent px-3 text-base app-border-strong">
                <button type="submit" class="min-h-12 rounded-lg px-6 text-base font-medium bg-brand">Guardar punto</button>
            </form>
            <template x-if="pin && !spot">
                <section class="border-t p-4 app-border-strong" style="background-color: var(--panel);">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1 basis-64">
                            <p x-text="pin.body" class="text-lg font-medium"></p>
                            <p class="text-sm app-muted"><span x-text="pin.closed ? 'Resuelto. ' : 'Abierto. '"></span><span x-text="pin.responsible ? `Responsable: ${pin.responsible}. ` : ''"></span><span x-text="pin.by"></span></p>
                        </div>
                        <div class="flex gap-2">
                            <label class="flex min-h-12 cursor-pointer items-center rounded-lg border px-4 text-base app-border-strong">Foto
                                <input type="file" accept="image/*" capture="environment" class="sr-only" @change="photoForPin($event)">
                            </label>
                            <button type="button" @click="record('pin_state', { pin: pin.uuid, closed: !pin.closed })" class="min-h-12 rounded-lg px-4 text-base font-medium bg-brand" x-text="pin.closed ? 'Abrir de nuevo' : 'Resuelto'"></button>
                        </div>
                    </div>
                    <div x-show="pin.photos.length" class="mt-3 flex gap-2 overflow-x-auto">
                        <template x-for="url in pin.photos" :key="url"><a :href="url" target="_blank" rel="noopener"><img :src="url" alt="Foto del punto" class="h-24 rounded-lg"></a></template>
                    </div>
                </section>
            </template>
        </div>
    </div>
</div>
@endsection
