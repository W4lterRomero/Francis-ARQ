<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AttachmentController extends Controller
{
    use AuthorizesRequests;

    public function show(Attachment $attachment): Response
    {
        $this->authorize('view', $attachment);

        return $this->stream($attachment);
    }

    /**
     * Callers must have checked access first.
     */
    public function stream(Attachment $attachment): Response
    {
        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        if ($attachment->disk === 's3') {
            return redirect()->away($disk->temporaryUrl($attachment->path, now()->addMinutes(30)));
        }

        return response()->file($disk->path($attachment->path), [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($attachment->original_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Attachment $attachment): Response
    {
        $this->authorize('view', $attachment);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
