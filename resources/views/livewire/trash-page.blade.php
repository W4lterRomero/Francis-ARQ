<div class="mx-auto max-w-6xl space-y-5">
    <div>
        <h1 class="text-xl font-semibold tracking-tight">Papelera</h1>
        <p class="text-xs app-muted">Restaura elementos en 1 clic. El vaciado definitivo elimina el archivo físico (incluyendo S3/Bucket) pero conserva el rastro en <a href="{{ route('logs.index') }}" class="text-emerald-500 hover:underline">Logs</a>.</p>
    </div>

    @php
        $sections = [
            ['title' => 'Proyectos', 'type' => 'project', 'items' => $projects, 'label' => fn ($i) => $i->name],
            ['title' => 'Fases', 'type' => 'phase', 'items' => $phases, 'label' => fn ($i) => "{$i->code} — {$i->name}"],
            ['title' => 'Tareas', 'type' => 'task', 'items' => $tasks, 'label' => fn ($i) => $i->title],
            ['title' => 'Comentarios', 'type' => 'comment', 'items' => $comments, 'label' => fn ($i) => \Illuminate\Support\Str::limit($i->body, 90)],
            ['title' => 'Adjuntos / Fotos', 'type' => 'attachment', 'items' => $attachments, 'label' => fn ($i) => "{$i->original_name} ({$i->humanSize()})"],
            ['title' => 'Estándares CAD', 'type' => 'cad', 'items' => $cadStandards, 'label' => fn ($i) => "{$i->name} ({$i->rgb_code})"],
            ['title' => 'Plantillas de fase', 'type' => 'template', 'items' => $templates, 'label' => fn ($i) => "{$i->code} — {$i->name}"],
        ];
        $hasAny = collect($sections)->contains(fn ($s) => $s['items']->count() > 0);
    @endphp

    @if(!$hasAny)
        <div class="rounded-lg border border-dashed p-12 text-center app-border">
            <p class="text-sm font-medium">La papelera está vacía</p>
            <p class="mt-1 text-xs app-muted">Los elementos eliminados aparecerán aquí para poder restaurarlos.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($sections as $section)
                @if($section['items']->count() > 0)
                    <div class="rounded-lg p-4 app-surface">
                        <h2 class="mb-2.5 font-mono text-[11px] font-semibold uppercase tracking-wider app-muted">{{ $section['title'] }} ({{ $section['items']->count() }})</h2>
                        <div class="divide-y app-border text-xs">
                            @foreach($section['items'] as $item)
                                <div class="flex flex-col gap-2 py-2 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="truncate font-medium">{{ $section['label']($item) }}</div>
                                        <div class="font-mono text-[10px] app-subtle">Eliminado {{ $item->deleted_at?->diffForHumans() }}</div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button wire:click="restoreItem('{{ $section['type'] }}', {{ $item->id }})"
                                                class="rounded border border-emerald-500/40 px-2.5 py-1 text-emerald-500 hover:bg-emerald-500/10">Restaurar</button>
                                        <button wire:click="forceDeleteItem('{{ $section['type'] }}', {{ $item->id }})"
                                                wire:confirm="¿Vaciar definitivamente este elemento? Si es un adjunto se borrará también del almacenamiento S3/local. El historial de logs permanecerá."
                                                class="rounded border border-red-500/40 px-2.5 py-1 text-red-400 hover:bg-red-500/10">Eliminar definitivo</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
