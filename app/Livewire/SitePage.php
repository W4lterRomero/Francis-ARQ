<?php

namespace App\Livewire;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\SiteItem;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.site')]
class SitePage extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public Project $project;

    #[Url]
    public string $tab = 'planos'; // planos | avance | foto

    public $photo = null;

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->project = $project;
    }

    public function setProgress(int $itemId, int $progress, ActivityLogger $logger): void
    {
        if (in_array($progress, SiteItem::PROGRESS_STEPS, true)) {
            $this->updateItem($itemId, 'progress', $progress, $logger);
        }
    }

    public function setBlocked(int $itemId, string $reason, ActivityLogger $logger): void
    {
        $reason = Str::limit(trim($reason), 250, '');
        $this->updateItem($itemId, 'blocked_reason', $reason === '' ? null : $reason, $logger);
    }

    public function savePhoto(int $itemId, ActivityLogger $logger): bool
    {
        $this->authorize('update', $this->project);
        $item = $this->project->siteItems()->findOrFail($itemId);
        $this->validate(['photo' => ['required', 'file', 'max:10240', 'mimetypes:image/jpeg,image/png,image/webp']]);

        $mime = (string) $this->photo->getMimeType();
        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $disk = config('filesystems.default', 'local');
        $path = $this->photo->storeAs("attachments/project-{$this->project->id}/site-item-{$item->id}", Str::uuid().'.'.$extension, [
            'disk' => $disk,
            'visibility' => 'private',
        ]);

        $attachment = Attachment::create([
            'user_id' => Auth::id(),
            'attachable_type' => SiteItem::class,
            'attachable_id' => $item->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($this->photo->getClientOriginalName(), 180, ''),
            'mime_type' => $mime,
            'size_bytes' => (int) $this->photo->getSize(),
        ]);

        $logger->log('attachment_uploaded', $attachment, "Foto de obra: {$item->name}", null, ['item' => $item->name, 'progress' => $item->progress], $this->project->id);
        $this->photo = null;
        $this->dispatch('toast', message: "Foto guardada en {$item->name}", type: 'success');

        return true;
    }

    protected function updateItem(int $itemId, string $field, int|string|null $value, ActivityLogger $logger): void
    {
        $this->authorize('update', $this->project);
        $item = $this->project->siteItems()->findOrFail($itemId);
        $old = $item->getAttribute($field);

        if ($old === $value) {
            return;
        }

        $item->update([$field => $value]);
        $logger->log('updated', $item, $item->name, [$field => $old], [$field => $value], $this->project->id, true);
        $this->dispatch('toast', message: 'Guardado', type: 'success');
    }

    public function render()
    {
        $sheets = $this->project->planSheets()->approved()->get();
        $items = $this->project->siteItems()->withCount('attachments')->get();

        return view('livewire.site-page', [
            'sheetsByLevel' => $sheets->groupBy('level'),
            'sheetsByCode' => $sheets->groupBy('code'),
            'items' => $items,
            'siteProgress' => $this->project->siteProgress(),
            'photos' => Attachment::where('attachable_type', SiteItem::class)
                ->whereIn('attachable_id', $items->pluck('id'))
                ->with(['user', 'attachable'])
                ->latest()
                ->limit(24)
                ->get(),
        ]);
    }
}
