<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    @forelse($photos as $photo)
        <a href="{{ $photo->viewUrl() }}" target="_blank" rel="noopener" wire:key="site-photo-{{ $photo->id }}" class="block overflow-hidden rounded-lg app-surface">
            <img src="{{ $photo->viewUrl() }}" alt="Foto de {{ $photo->attachable?->name ?? $photo->attachable?->body }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
            <span class="block px-3 py-2">
                <span class="block truncate text-base font-medium">{{ $photo->attachable?->name ?? $photo->attachable?->body }}</span>
                <span class="block text-sm app-muted">{{ $photo->created_at->timezone(config('app.site_timezone'))->format('d/m/Y H:i') }}, {{ $photo->user?->name }}@if($photo->attachable?->sheet_code), hoja {{ $photo->attachable->sheet_code }}@endif</span>
            </span>
        </a>
    @empty
        <p class="col-span-full text-base app-muted">Todavía no hay fotos de esta obra.</p>
    @endforelse
</div>
