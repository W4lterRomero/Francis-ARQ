<?php

namespace App\Http\Controllers;

use App\Models\PlanSheet;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class PlanSheetController extends Controller
{
    use AuthorizesRequests;

    /**
     * Streamed through the app, never redirected to the bucket, so the viewer needs no CORS setup.
     */
    public function show(PlanSheet $planSheet): Response
    {
        abort_unless($planSheet->project !== null, 404);
        $this->authorize('view', $planSheet->project);

        $disk = Storage::disk($planSheet->disk);
        abort_unless($disk->exists($planSheet->path), 404);

        return $disk->response($planSheet->path, "hoja-{$planSheet->id}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
