<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\PlanSheet;
use App\Models\Project;
use App\Models\SiteItem;
use App\Models\SitePin;
use App\Services\SiteOperationActions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The tablet view. It is not a Livewire page because it has to work with no connection: the browser keeps
 * the page, a copy of the data and the approved sheets, and sends what was recorded when it can.
 */
class SiteController extends Controller
{
    use AuthorizesRequests;

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        return view('site', ['project' => $project, 'title' => "{$project->name} — Obra"]);
    }

    public function data(Project $project): JsonResponse
    {
        $this->authorize('view', $project);
        $local = fn ($date): string => $date->timezone(config('app.site_timezone'))->format('d/m/Y H:i');
        $photoUrl = fn (Attachment $photo): string => route('attachments.show', $photo, false);
        $items = $project->siteItems()->get();

        return response()->json([
            'csrf' => csrf_token(),
            'user' => request()->user()->only('id', 'name'),
            'project' => $project->only('id', 'name', 'location'),
            'sheets' => $project->planSheets()->approved()->get()->map(fn (PlanSheet $sheet) => [
                ...$sheet->only('id', 'sheet_key', 'code', 'name', 'level', 'revision'),
                'approved' => $sheet->approved_at->timezone(config('app.site_timezone'))->format('d/m/Y'),
                'url' => route('plan-sheets.show', $sheet, false),
            ]),
            'items' => $items->map(fn (SiteItem $item) => $item->only('id', 'name', 'sheet_code', 'weight', 'progress', 'blocked_reason')),
            'pins' => $project->sitePins()->with(['attachments', 'creator'])->get()->map(fn (SitePin $pin) => [
                ...$pin->only('uuid', 'sheet_key', 'page', 'x', 'y', 'body', 'responsible'),
                'closed' => $pin->closed_at !== null,
                'by' => $pin->creator?->name.', '.$local($pin->created_at),
                'photos' => $pin->attachments->map($photoUrl),
            ]),
            'photos' => Attachment::where('attachable_type', SiteItem::class)->whereIn('attachable_id', $items->pluck('id'))
                ->with(['user', 'attachable'])->latest()->limit(24)->get()
                ->map(fn (Attachment $photo) => [
                    'url' => $photoUrl($photo),
                    'label' => $photo->attachable?->name,
                    'detail' => $local($photo->created_at).', '.$photo->user?->name,
                ]),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Project $project, SiteOperationActions $actions): Response
    {
        $this->authorize('update', $project);
        $operation = $request->validate([
            'uuid' => ['required', 'uuid'],
            'type' => ['required', Rule::in(['progress', 'blocked', 'pin', 'pin_state', 'photo'])],
            'at' => ['required', 'integer', 'min:0'],
        ]);
        $data = $request->validate(match ($operation['type']) {
            'progress' => ['item_id' => ['required', 'integer'], 'progress' => ['required', 'integer', Rule::in(SiteItem::PROGRESS_STEPS)]],
            'blocked' => ['item_id' => ['required', 'integer'], 'reason' => ['nullable', 'string', 'max:250']],
            'pin' => [
                'pin' => ['required', 'uuid'],
                'sheet_id' => ['required', 'integer'],
                'page' => ['required', 'integer', 'between:1,1000'],
                'x' => ['required', 'numeric', 'between:0,1'],
                'y' => ['required', 'numeric', 'between:0,1'],
                'body' => ['required', 'string', 'max:1000'],
                'responsible' => ['nullable', 'string', 'max:120'],
            ],
            'pin_state' => ['pin' => ['required', 'uuid'], 'closed' => ['required', 'boolean']],
            'photo' => [
                'item_id' => ['required_without:pin', 'integer'],
                'pin' => ['required_without:item_id', 'uuid'],
                'photo' => ['required', 'file', 'max:10240', 'mimetypes:image/jpeg,image/png,image/webp'],
            ],
        });

        $actions->apply($project, $request->user(), $operation['uuid'], $operation['type'], (int) $operation['at'], $data, $request->file('photo'));

        return response()->noContent();
    }
}
