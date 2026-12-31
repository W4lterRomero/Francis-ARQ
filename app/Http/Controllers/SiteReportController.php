<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\SiteItem;
use App\Models\SitePin;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteReportController extends Controller
{
    use AuthorizesRequests;

    /**
     * Daily site report, written only from what was already recorded that day.
     */
    public function show(Request $request, Project $project): View
    {
        $this->authorize('view', $project);
        $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']]);

        $timezone = config('app.site_timezone');
        $day = CarbonImmutable::parse($request->input('fecha') ?? now($timezone)->toDateString(), $timezone)->startOfDay();
        $range = [$day->utc(), $day->endOfDay()->utc()];

        $logs = ActivityLog::where('project_id', $project->id)->whereBetween('created_at', $range)->orderBy('id')->get();
        $items = $project->siteItems()->withTrashed()->get()->keyBy('id');
        $pins = $project->sitePins()->withTrashed()->get()->keyBy('id');

        $progress = $logs
            ->filter(fn (ActivityLog $log) => $log->subject_type === SiteItem::class && isset($log->new_values['progress']))
            ->groupBy('subject_id')
            ->map(fn ($changes, $id) => [
                'name' => $items[$id]->name ?? $changes->last()->subject_label,
                'from' => $changes->first()->old_values['progress'] ?? 0,
                'to' => $changes->last()->new_values['progress'],
            ])
            ->filter(fn (array $change) => $change['from'] !== $change['to']);

        return view('exports.site-report', [
            'project' => $project,
            'day' => $day,
            'siteProgress' => $project->siteProgress(),
            'isToday' => $day->isSameDay(now($timezone)),
            'progress' => $progress,
            'blocked' => $items->filter(fn (SiteItem $item) => ! $item->trashed() && $item->blocked_reason),
            'newPins' => $pins->filter(fn (SitePin $pin) => ! $pin->trashed() && $pin->created_at->between(...$range)),
            'closedPins' => $pins->filter(fn (SitePin $pin) => ! $pin->trashed() && $pin->closed_at?->between(...$range)),
            'events' => $logs->whereIn('action', ['sheet_approved', 'sheet_withdrawn']),
            'photos' => Attachment::with(['attachable', 'user'])
                ->whereBetween('created_at', $range)
                ->where(fn ($query) => $query
                    ->where(fn ($q) => $q->where('attachable_type', SiteItem::class)->whereIn('attachable_id', $items->keys()))
                    ->orWhere(fn ($q) => $q->where('attachable_type', SitePin::class)->whereIn('attachable_id', $pins->keys())))
                ->oldest()
                ->get(),
        ]);
    }
}
