<?php

namespace App\Services;

use App\Models\Project;
use App\Models\SiteItem;
use App\Models\SiteOperation;
use App\Models\SitePin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Applies what a tablet recorded, maybe days later. Everything keeps the time it happened on site.
 */
class SiteOperationActions
{
    public function __construct(
        protected ActivityLogger $logger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function apply(Project $project, User $user, string $uuid, string $type, int $occurredMs, array $data, ?UploadedFile $photo = null): void
    {
        if (SiteOperation::where('uuid', $uuid)->exists()) {
            return;
        }

        // A tablet with a wrong clock must not write into the future or the distant past.
        $now = CarbonImmutable::now();
        $at = CarbonImmutable::createFromTimestampMs($occurredMs)->min($now)->max($now->subDays(90));

        DB::transaction(function () use ($project, $user, $uuid, $type, $at, $data, $photo) {
            SiteOperation::create(['uuid' => $uuid, 'project_id' => $project->id, 'user_id' => $user->id, 'type' => $type, 'occurred_at' => $at]);

            match ($type) {
                'progress' => $this->updateItem($project, $user, (int) $data['item_id'], 'progress', (int) $data['progress'], $at),
                'blocked' => $this->updateItem($project, $user, (int) $data['item_id'], 'blocked_reason', trim((string) ($data['reason'] ?? '')) ?: null, $at),
                'pin' => $this->addPin($project, $user, $data, $at),
                'pin_state' => $this->setPinState($project, $user, $data, $at),
                'photo' => $this->attachPhoto($project, $user, $data, $photo, $at),
            };
        });
    }

    protected function updateItem(Project $project, User $user, int $itemId, string $field, int|string|null $value, CarbonImmutable $at): void
    {
        $item = $project->siteItems()->findOrFail($itemId);
        $old = $item->getAttribute($field);
        if ($old === $value) {
            return;
        }

        $item->update([$field => $value]);
        $this->logger->log('updated', $item, $item->name, [$field => $old], [$field => $value], $project->id, true, userId: $user->id, occurredAt: $at);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function addPin(Project $project, User $user, array $data, CarbonImmutable $at): void
    {
        $sheet = $project->planSheets()->withTrashed()->findOrFail($data['sheet_id']);
        $pin = $project->sitePins()->make([
            'uuid' => $data['pin'],
            'sheet_key' => $sheet->sheet_key,
            'page' => $data['page'],
            'x' => $data['x'],
            'y' => $data['y'],
            'body' => trim((string) $data['body']),
            'responsible' => trim((string) ($data['responsible'] ?? '')) ?: null,
            'created_by' => $user->id,
        ]);
        $pin->created_at = $at;
        $pin->save();
        $this->logger->log('pin_added', $pin, $pin->body, null, ['sheet' => $sheet->label(), 'level' => $sheet->level, 'responsible' => $pin->responsible], $project->id, userId: $user->id, occurredAt: $at);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function setPinState(Project $project, User $user, array $data, CarbonImmutable $at): void
    {
        $pin = $project->sitePins()->where('uuid', $data['pin'])->firstOrFail();
        $closed = (bool) $data['closed'];
        $pin->update(['closed_at' => $closed ? $at : null]);
        $this->logger->log($closed ? 'pin_closed' : 'pin_reopened', $pin, $pin->body, null, null, $project->id, userId: $user->id, occurredAt: $at);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function attachPhoto(Project $project, User $user, array $data, UploadedFile $photo, CarbonImmutable $at): void
    {
        /** @var SiteItem|SitePin $subject */
        $subject = isset($data['pin'])
            ? $project->sitePins()->where('uuid', $data['pin'])->firstOrFail()
            : $project->siteItems()->findOrFail($data['item_id']);
        $label = $subject instanceof SitePin ? Str::limit($subject->body, 60) : $subject->name;

        $mime = (string) $photo->getMimeType();
        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $disk = config('filesystems.default', 'local');
        $folder = Str::kebab(class_basename($subject));
        $path = $photo->storeAs("attachments/project-{$project->id}/{$folder}-{$subject->id}", Str::uuid().'.'.$extension, [
            'disk' => $disk,
            'visibility' => 'private',
        ]);
        abort_if($path === false, 500);

        $attachment = $subject->attachments()->make([
            'user_id' => $user->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($photo->getClientOriginalName(), 180, ''),
            'mime_type' => $mime,
            'size_bytes' => (int) $photo->getSize(),
        ]);
        $attachment->created_at = $at;
        $attachment->save();
        $this->logger->log('attachment_uploaded', $attachment, "Foto de obra: {$label}", null, ['item' => $label], $project->id, userId: $user->id, occurredAt: $at);
    }
}
