<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\SiteItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * Read-only page for the owner of the house. The private link is the only key, so it shows progress and
 * photos and nothing else: no plans, marked points or reasons for delays.
 */
class ClientViewController extends Controller
{
    public function show(string $token): Response
    {
        $project = $this->projectFor($token);

        return response()->view('client', [
            'project' => $project,
            'token' => $token,
            'siteProgress' => $project->siteProgress(),
            'items' => $project->siteItems()->get(),
            'photos' => $this->photos($project)->with('attachable')->latest()->limit(60)->get(),
        ])->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'private, no-store']);
    }

    public function photo(string $token, int $attachment, AttachmentController $attachments): BaseResponse
    {
        return $attachments->stream($this->photos($this->projectFor($token))->findOrFail($attachment));
    }

    protected function projectFor(string $token): Project
    {
        return Project::where('client_token', $token)->firstOrFail();
    }

    protected function photos(Project $project): Builder
    {
        return Attachment::query()->where('attachable_type', SiteItem::class)->whereIn('attachable_id', $project->siteItems()->pluck('id'));
    }
}
