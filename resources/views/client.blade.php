<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $project->name }}: avance de obra</title>
    @vite(['resources/css/app.css'])
</head>
<body class="lamina antialiased">
    <main class="mx-auto my-3 max-w-[900px] border app-border-strong">
        <x-office-logo class="py-7 text-[16px]" />
        <p class="px-5 py-3 text-base lamina-row"><b>Proyecto:</b> {{ $project->name }}</p>
        @if($project->location)<p class="px-5 py-3 text-base lamina-row"><b>Ubicación:</b> {{ $project->location }}</p>@endif
        <section class="flex items-center gap-6 border-b px-5 py-6 app-border-strong">
            <span class="h-24 w-24 quarters" style="--done: {{ $siteProgress }}%"></span>
            <div><h1 class="text-base">AVANCE DE OBRA:</h1><span class="text-6xl leading-tight tracking-tight">{{ $siteProgress }}%</span></div>
        </section>

        <div class="px-5 pb-6">
        <section class="mb-10 mt-3">
            @foreach($items as $item)
                <div class="flex items-center gap-4 py-2.5 text-base lamina-row">
                    <span class="h-6 w-6 quarters" style="--done: {{ $item->progress }}%"></span>
                    <span class="min-w-0 flex-1">{{ $item->name }}</span>
                    <span class="tabular-nums">{{ $item->progress }}%</span>
                </div>
            @endforeach
        </section>

        <div class="mb-7 lamina-title"><h2 class="pl-2 text-2xl uppercase">Fotos</h2></div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @forelse($photos as $photo)
                <a href="{{ route('client.photo', [$token, $photo]) }}" class="block border app-border-strong">
                    <img src="{{ route('client.photo', [$token, $photo]) }}" alt="Foto de {{ $photo->attachable?->name }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    <span class="block px-3 py-2 text-sm"><span class="font-medium">{{ $photo->attachable?->name }}</span>, {{ $photo->created_at->timezone(config('app.site_timezone'))->format('d/m/Y') }}</span>
                </a>
            @empty
                <p class="col-span-full text-base app-muted">Todavía no hay fotos.</p>
            @endforelse
        </div>
        </div>
    </main>
</body>
</html>
