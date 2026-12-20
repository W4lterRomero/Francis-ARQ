<div class="mx-auto flex max-w-xl flex-col items-center justify-center py-20 text-center">
    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl app-surface">
        <svg class="h-6 w-6 text-ok" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
    </div>
    <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-0.5 font-mono text-[10.5px] font-medium uppercase tracking-wider text-ok">
        Próximamente
    </span>
    <h1 class="mt-3 text-[20px] font-semibold tracking-tight">Finanzas</h1>
    <p class="mt-1.5 text-[13px] app-muted">
        Módulo reservado para una próxima versión de control administrativo por proyecto.
    </p>

    <div class="mt-6 w-full rounded-lg p-4 text-left app-surface">
        <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wider app-subtle">Funciones planeadas</div>
        <ul class="space-y-1.5 text-[13px] app-muted">
            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Presupuestos y honorarios por especialidad</li>
            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Control de anticipos, hitos y saldos por cliente</li>
            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Registro de gastos de ploteo, trámites y visitas</li>
            <li class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Exportación contable CSV / PDF</li>
        </ul>
    </div>

    <a href="{{ route('dashboard') }}" class="mt-5 rounded-md border px-3.5 py-1.5 text-[12px] font-medium app-border app-hover">
        Volver a Inicio
    </a>
</div>
