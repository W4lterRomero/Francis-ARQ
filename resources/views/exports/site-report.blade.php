<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de obra — {{ $project->name }} — {{ $day->format('d/m/Y') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        body {  background: #fff; color: #18181b; margin: 24px auto; max-width: 900px; padding: 0 16px; font-size: 14px; line-height: 1.45; }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; border-bottom: 1.5px dotted #8a8a8a; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { font-size: 22px; margin: 0; } h2 { font-size: 16px; text-transform: uppercase; margin: 24px 0 8px; border-bottom: 2px solid #000; }
        .total { font-size: 44px; line-height: 1.1; text-align: right; } .muted { color: #52525b; }
        ul { margin: 0; padding-left: 18px; list-style: disc; } li { margin-bottom: 3px; }
        .photos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; } figure { margin: 0; break-inside: avoid; }
        figure img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border: 1px solid #000; } figcaption { font-size: 12px; }
        body .office-logo { print-color-adjust: exact; -webkit-print-color-adjust: exact; } .controls { display: flex; gap: 10px; margin-bottom: 20px; } button, input { font: inherit; border: 1px solid #000; padding: 8px 12px; }
        @media print { .controls { display: none; } body { margin: 0; } }
    </style>
</head>
<body class="lamina">
    <form class="controls" method="get">
        <input type="date" name="fecha" value="{{ $day->format('Y-m-d') }}" aria-label="Día" onchange="this.form.submit()">
        <button type="button" onclick="window.print()">Imprimir o guardar PDF</button>
    </form>

    <x-office-logo class="mb-4 py-5 text-[14px]" />
    <header>
        <div>
            <h1>{{ $project->name }}</h1>
            <div class="muted">Reporte de obra, {{ $day->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}</div>
        </div>
        @if($isToday)<div class="total">{{ $siteProgress }}%<div class="muted" style="font-size:12px;font-weight:400;">avance total</div></div>@endif
    </header>

    @if($progress->isEmpty() && $newPins->isEmpty() && $closedPins->isEmpty() && $photos->isEmpty() && $events->isEmpty())
        <p>No se registró actividad ese día.</p>
    @endif

    @if($progress->isNotEmpty())
        <h2>Avance del día</h2>
        <ul>@foreach($progress as $change)<li>{{ $change['name'] }}: de {{ $change['from'] }}% a {{ $change['to'] }}%</li>@endforeach</ul>
    @endif

    @if($isToday && $blocked->isNotEmpty())
        <h2>Partidas detenidas</h2>
        <ul>@foreach($blocked as $item)<li>{{ $item->name }}: {{ $item->blocked_reason }}</li>@endforeach</ul>
    @endif

    @foreach(['Puntos nuevos' => $newPins, 'Puntos resueltos' => $closedPins] as $title => $pins)
        @if($pins->isNotEmpty())
            <h2>{{ $title }}</h2>
            <ul>@foreach($pins as $pin)<li>{{ $pin->body }}@if($pin->responsible) <span class="muted">(responsable: {{ $pin->responsible }})</span>@endif</li>@endforeach</ul>
        @endif
    @endforeach

    @if($events->isNotEmpty())
        <h2>Planos</h2>
        <ul>@foreach($events as $event)<li>{{ $event->actionLabel() }}: {{ $event->subject_label }}</li>@endforeach</ul>
    @endif

    @if($photos->isNotEmpty())
        <h2>Fotos</h2>
        <div class="photos">
            @foreach($photos as $photo)
                <figure><img src="{{ $photo->viewUrl() }}" alt=""><figcaption>{{ $photo->attachable?->name ?? $photo->attachable?->body }}, {{ $photo->created_at->timezone(config('app.site_timezone'))->format('H:i') }}</figcaption></figure>
            @endforeach
        </div>
    @endif
</body>
</html>
