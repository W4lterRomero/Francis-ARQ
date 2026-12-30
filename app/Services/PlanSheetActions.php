<?php

namespace App\Services;

use App\Models\PlanSheet;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PlanSheetActions
{
    public function __construct(
        protected ActivityLogger $logger
    ) {}

    /**
     * Read code, name and level from the path ARQINTERNO publishes, such as
     * "CASA N2_HOJAS/10 Electrico.pdf" or "NIVELES 02 Arquitectonica.pdf".
     *
     * @return array{code: ?string, name: string, level: string}
     */
    public function parsePath(string $path, string $defaultLevel): array
    {
        $segments = explode('/', str_replace('\\', '/', $path));
        $stem = trim((string) preg_replace('/\.pdf$/i', '', array_pop($segments)));
        $folder = (string) array_pop($segments);
        $level = trim($defaultLevel) ?: 'General';

        if (preg_match('/^NIVELES\s+(.+)$/iu', $stem, $merged)) {
            $stem = $merged[1];
            $level = 'Varios niveles';
        } elseif (preg_match('/(?:^|[\s_-])N(?:IVEL)?\s*(\d+)(?:_HOJAS)?$/iu', $folder, $found)) {
            $level = "Nivel {$found[1]}";
        }

        $code = null;
        if (preg_match('/^(\d{1,3})[\s._-]+(.+)$/u', $stem, $numbered)) {
            $code = str_pad($numbered[1], 2, '0', STR_PAD_LEFT);
            $stem = $numbered[2];
        }

        return [
            'code' => $code,
            'name' => Str::limit($stem, 200, ''),
            'level' => Str::limit($level, 60, ''),
        ];
    }

    public function store(Project $project, User $user, UploadedFile $file, string $path, string $defaultLevel): PlanSheet
    {
        $parsed = $this->parsePath($path, $defaultLevel);
        $key = Str::limit(mb_strtolower(implode('|', [$parsed['level'], $parsed['code'], $parsed['name']])), 255, '');
        $disk = config('filesystems.default', 'local');
        $storedPath = $file->storeAs("plan-sheets/project-{$project->id}", Str::uuid().'.pdf', [
            'disk' => $disk,
            'visibility' => 'private',
        ]);

        return DB::transaction(function () use ($project, $user, $file, $path, $parsed, $key, $disk, $storedPath) {
            $sheet = PlanSheet::create([
                ...$parsed,
                'project_id' => $project->id,
                'sheet_key' => $key,
                'revision' => (PlanSheet::where('project_id', $project->id)->where('sheet_key', $key)->max('revision') ?? 0) + 1,
                'disk' => $disk,
                'path' => $storedPath,
                'original_name' => Str::limit(basename(str_replace('\\', '/', $path)), 180, ''),
                'size_bytes' => (int) $file->getSize(),
                'uploaded_by' => $user->id,
            ]);

            $this->logger->log('sheet_uploaded', $sheet, $this->logLabel($sheet), null, ['revision' => $sheet->revision], $project->id);

            return $sheet;
        });
    }

    /**
     * Only one revision per sheet is ever approved, so withdrawing it never brings an older one back to the site.
     */
    public function approve(PlanSheet $sheet, User $user): void
    {
        DB::transaction(function () use ($sheet, $user) {
            PlanSheet::where('project_id', $sheet->project_id)
                ->where('sheet_key', $sheet->sheet_key)
                ->update(['approved_at' => null, 'approved_by' => null]);

            $sheet->refresh()->update(['approved_at' => now(), 'approved_by' => $user->id]);
            $this->logger->log('sheet_approved', $sheet, $this->logLabel($sheet), null, ['revision' => $sheet->revision], $sheet->project_id);
        });
    }

    public function withdraw(PlanSheet $sheet): void
    {
        $sheet->update(['approved_at' => null, 'approved_by' => null]);
        $this->logger->log('sheet_withdrawn', $sheet, $this->logLabel($sheet), null, ['revision' => $sheet->revision], $sheet->project_id);
    }

    public function deleteDraft(PlanSheet $sheet): bool
    {
        if ($sheet->approved_at !== null) {
            return false;
        }

        $sheet->delete();
        Storage::disk($sheet->disk)->delete($sheet->path);
        $this->logger->log('sheet_deleted', $sheet, $this->logLabel($sheet), ['revision' => $sheet->revision], null, $sheet->project_id);

        return true;
    }

    protected function logLabel(PlanSheet $sheet): string
    {
        return "{$sheet->label()} · {$sheet->level} · rev. {$sheet->revision}";
    }
}
