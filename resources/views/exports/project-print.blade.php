<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte — {{ $project->name }}</title>
    <style>
        body { font-family: Inter, -apple-system, sans-serif; background: #ffffff; color: #09090b; margin: 24px; font-size: 12px; }
        .mono { font-family: 'JetBrains Mono', ui-monospace, monospace; font-variant-numeric: tabular-nums; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #10b981; padding-bottom: 12px; margin-bottom: 16px; }
        .bar-bg { width: 220px; height: 8px; background: #e4e4e7; border-radius: 99px; overflow: hidden; }
        .bar-fill { height: 100%; background: #10b981; }
        .meta { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 16px; padding: 10px 12px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 11px; }
        .notes { margin-bottom: 16px; padding: 10px 12px; border: 1px solid #e4e4e7; border-radius: 6px; background: #fafafa; }
        .phase { margin-bottom: 12px; break-inside: avoid; }
        .phase-head { background: #f4f4f5; padding: 5px 10px; font-weight: 600; display: flex; justify-content: space-between; border-left: 3px solid #10b981; font-size: 11.5px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border-bottom: 1px solid #e4e4e7; padding: 4px 8px; text-align: left; }
        th { font-size: 10.5px; color: #52525b; text-transform: uppercase; background: #fafafa; }
        .ok { color: #047857; font-weight: 700; width: 24px; }
        .pending { color: #71717a; width: 24px; }
        .swatch { display: inline-block; width: 10px; height: 10px; border-radius: 2px; border: 1px solid rgba(0,0,0,0.2); vertical-align: middle; margin-right: 4px; }
        @media print { .no-print { display: none; } body { margin: 12px; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:14px;">
        <button onclick="window.print()" style="background:#10b981;color:#09090b;border:none;padding:8px 14px;border-radius:6px;font-weight:600;cursor:pointer;">Imprimir / Guardar PDF</button>
    </div>

    <div class="header">
        <div>
            <div class="mono" style="font-size:10px;letter-spacing:1px;color:#52525b;text-transform:uppercase;">Control de Avances 2026 — Francis Planos</div>
            <h1 style="margin:4px 0 0;font-size:20px;">{{ $project->name }}</h1>
        </div>
        <div style="text-align:right;">
            <div class="mono" style="font-size:24px;font-weight:700;color:#047857;">{{ $progress }}%</div>
            <div class="mono" style="font-size:11px;color:#52525b;">{{ $completed }} / {{ $total }} tareas completadas</div>
            <div class="bar-bg" style="margin-top:4px;"><div class="bar-fill" style="width:{{ $progress }}%"></div></div>
        </div>
    </div>

    <div class="meta">
        <div><strong>Cliente:</strong> {{ $project->client_name ?: '—' }}</div>
        <div><strong>Ubicación:</strong> {{ $project->location ?: '—' }}</div>
        <div><strong>Escala base:</strong> <span class="mono">{{ $project->base_scale ?: '1:50' }}</span></div>
        <div><strong>Entrega:</strong> <span class="mono">{{ $project->due_date?->format('d/m/Y') ?: '—' }}</span></div>
        <div><strong>Responsable:</strong> {{ $project->responsible ?: '—' }}</div>
        <div><strong>Revisión:</strong> <span class="mono">{{ $project->revision ?: 'Rev. 0' }}</span></div>
        <div><strong>Estado:</strong> {{ \App\Models\Project::STATUSES[$project->status] ?? $project->status }}</div>
        @foreach($project->custom_fields ?? [] as $cf)
            <div><strong>{{ $cf['label'] ?? 'Campo' }}:</strong> {{ ($cf['value'] ?? '') !== '' ? $cf['value'] : '—' }}</div>
        @endforeach
    </div>

    @if($project->notes_markdown)
        <div class="notes">
            <strong style="font-size:11px;text-transform:uppercase;color:#52525b;">Notas del proyecto</strong>
            <div style="margin-top:4px;">{!! \App\Support\SafeMarkdown::render($project->notes_markdown) !!}</div>
        </div>
    @endif

    @foreach($project->phases as $phase)
        <div class="phase">
            <div class="phase-head">
                <span><span class="mono">{{ $phase->code }}</span> — {{ $phase->name }}</span>
                <span class="mono">{{ $phase->completed_tasks_count }} / {{ $phase->tasks_count }}</span>
            </div>
            <table>
                @foreach($phase->tasks as $task)
                    <tr>
                        <td class="{{ $task->is_completed ? 'ok' : 'pending' }}">{{ $task->is_completed ? '✓' : '○' }}</td>
                        <td>{{ $task->title }}</td>
                        <td class="mono" style="width:72px;text-align:right;color:#52525b;font-size:10px;">{{ $task->scale }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endforeach

    @php $cadStandards = \App\Models\CadColorStandard::orderBy('sort_order')->get(); @endphp
    @if($cadStandards->count())
        <div class="phase" style="margin-top:18px;">
            <div class="phase-head">
                <span>Estándares CAD — True Color RGB</span>
                <span class="mono">{{ $cadStandards->count() }} códigos</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Color</th>
                        <th>RGB</th>
                        <th>HEX</th>
                        <th>Uso</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cadStandards as $std)
                        <tr>
                            <td><span class="swatch" style="background:{{ $std->hex_preview }}"></span>{{ $std->name }}</td>
                            <td class="mono">{{ $std->rgb_code }}</td>
                            <td class="mono">{{ $std->hex_preview }}</td>
                            <td style="font-size:11px;color:#52525b;">{{ $std->usage_notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</body>
</html>
