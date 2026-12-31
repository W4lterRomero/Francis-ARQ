<?php

namespace App\Livewire;

use App\Models\Attachment;
use App\Models\PlanSheet;
use App\Models\Project;
use App\Models\SiteItem;
use App\Services\ActivityLogger;
use App\Services\PlanSheetActions;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class SiteOfficePage extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public Project $project;

    public $sheetFile = null;

    public string $level = 'Nivel 1';

    public string $newItemName = '';

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->project = $project;
    }

    /**
     * Which files of the connected folder changed since they were last sent.
     *
     * @param  list<array{path: string, modified: int}>  $files
     * @return list<string>
     */
    public function changedFiles(array $files, PlanSheetActions $actions): array
    {
        $this->authorize('view', $this->project);
        $known = PlanSheet::withTrashed()->where('project_id', $this->project->id)->whereNotNull('source_modified')->get(['source_path', 'source_modified'])
            ->mapWithKeys(fn ($file) => ["{$file->source_path}|{$file->source_modified}" => true]);

        return collect($files)
            ->filter(fn ($file) => ! $known->has($actions->sourcePath((string) $file['path']).'|'.(int) $file['modified']))
            ->pluck('path')->values()->all();
    }

    /**
     * Called once per file: the server accepts 12 MB per request, so a folder cannot go in a single one.
     */
    public function storeSheet(string $path, int $modified, PlanSheetActions $actions): bool
    {
        $this->authorize('update', $this->project);
        $this->validate([
            'sheetFile' => ['required', 'file', 'max:10240', 'mimetypes:application/pdf'],
            'level' => ['required', 'string', 'max:60'],
        ]);

        $actions->store($this->project, Auth::user(), $this->sheetFile, $path, $this->level, $modified);
        $this->sheetFile = null;

        return true;
    }

    public function approveSheet(int $sheetId, PlanSheetActions $actions): void
    {
        $this->authorize('update', $this->project);
        $actions->approve($this->project->planSheets()->findOrFail($sheetId), Auth::user());
        $this->dispatch('toast', message: 'Hoja aprobada: ya se ve en obra', type: 'success');
    }

    public function withdrawSheet(int $sheetId, PlanSheetActions $actions): void
    {
        $this->authorize('update', $this->project);
        $actions->withdraw($this->project->planSheets()->findOrFail($sheetId));
        $this->dispatch('toast', message: 'Hoja retirada de obra', type: 'info');
    }

    public function deleteSheet(int $sheetId, PlanSheetActions $actions): void
    {
        $this->authorize('update', $this->project);
        $deleted = $actions->deleteDraft($this->project->planSheets()->findOrFail($sheetId));
        $this->dispatch('toast', message: $deleted ? 'Borrador eliminado' : 'Retira la hoja de obra antes de eliminarla', type: $deleted ? 'info' : 'error');
    }

    public function createClientLink(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $this->project->forceFill(['client_token' => Str::random(48)])->save();
        $logger->log('client_link_created', $this->project, $this->project->name, projectId: $this->project->id);
    }

    public function removeClientLink(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $this->project->forceFill(['client_token' => null])->save();
        $logger->log('client_link_removed', $this->project, $this->project->name, projectId: $this->project->id);
        $this->dispatch('toast', message: 'El enlace anterior ya no abre', type: 'info');
    }

    public function loadSuggestedItems(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        if ($this->project->siteItems()->exists()) {
            return;
        }

        foreach (SiteItem::SUGGESTED as $index => $suggested) {
            $this->project->siteItems()->create([...$suggested, 'sort_order' => $index]);
        }
        $logger->log('created', $this->project, 'Partidas de obra sugeridas', null, ['count' => count(SiteItem::SUGGESTED)], $this->project->id);
    }

    public function addItem(ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $this->validate(['newItemName' => ['required', 'string', 'max:120']]);

        $item = $this->project->siteItems()->create([
            'name' => trim($this->newItemName),
            'sort_order' => ($this->project->siteItems()->max('sort_order') ?? -1) + 1,
        ]);
        $logger->log('created', $item, $item->name, null, ['weight' => 1], $this->project->id);
        $this->newItemName = '';
    }

    public function updateItemField(int $itemId, string $field, string $value, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $item = $this->project->siteItems()->findOrFail($itemId);
        $value = trim($value);

        $clean = match ($field) {
            'name' => $value === '' ? null : mb_substr($value, 0, 120),
            'weight' => ctype_digit($value) && (int) $value <= 1000 ? (int) $value : null,
            'sheet_code' => mb_substr($value, 0, 10),
            default => null,
        };
        if ($clean === null) {
            $this->dispatch('toast', message: 'Valor no válido, no se guardó', type: 'error');

            return;
        }
        if ($field === 'sheet_code' && $clean === '') {
            $clean = null;
        }

        $old = $item->getAttribute($field);
        $item->update([$field => $clean]);
        $logger->log('updated', $item, $item->name, [$field => $old], [$field => $clean], $this->project->id, true);
        $this->dispatch('toast', message: 'Guardado', type: 'success');
    }

    public function trashItem(int $itemId, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $item = $this->project->siteItems()->findOrFail($itemId);
        $item->delete();
        $logger->log('trashed', $item, $item->name, null, null, $this->project->id, true);
        $this->dispatch('toast', message: 'Partida quitada. Se puede restaurar desde Logs', type: 'info');
    }

    public function render()
    {
        $sheets = $this->project->planSheets()->get();
        $items = $this->project->siteItems()->withCount('attachments')->get();

        return view('livewire.site-office-page', [
            'sheetGroups' => $sheets->groupBy('sheet_key'),
            'pendingCount' => $sheets->groupBy('sheet_key')->filter(fn ($revisions) => $revisions->first()->approved_at === null)->count(),
            'items' => $items,
            'totalWeight' => $items->sum('weight'),
            'siteProgress' => $this->project->siteProgress(),
            'photos' => Attachment::where('attachable_type', SiteItem::class)
                ->whereIn('attachable_id', $items->pluck('id'))
                ->with(['user', 'attachable'])
                ->latest()
                ->limit(8)
                ->get(),
        ]);
    }
}
