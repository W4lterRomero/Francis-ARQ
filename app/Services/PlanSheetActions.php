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
        $level = $this->levelFromPath($path, $defaultLevel);

        if (preg_match('/^NIVELES\s+(.+)$/iu', $stem, $merged)) {
            $stem = $merged[1];
            $level = 'Varios niveles';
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

    /**
     * The drawing name carries the level: "CASA N2_HOJAS/10 Electrico.pdf" is level 2.
     */
    public function levelFromPath(string $path, string $defaultLevel): string
    {
        if (preg_match('/(?:^|[\/\s_-])N(?:IVEL)?\s*(\d+)_HOJAS\//iu', str_replace('\\', '/', $path), $found)) {
            return "Nivel {$found[1]}";
        }

        return Str::limit(trim($defaultLevel) ?: 'General', 60, '');
    }

    /**
     * Same file reached through the house folder or through its own folder gives the same path.
     */
    public function sourcePath(string $path): string
    {
        return Str::limit(implode('/', array_slice(explode('/', str_replace('\\', '/', $path)), -2)), 255, '');
    }

    public function store(Project $project, User $user, UploadedFile $file, string $path, string $defaultLevel, ?int $modified = null): PlanSheet
    {
        $source = $this->sourcePath($path);
        $known = $modified === null ? null : PlanSheet::withTrashed()
            ->where('project_id', $project->id)->where('source_path', $source)->where('source_modified', $modified)->first();
        if ($known) {
            return $known;
        }

        $parsed = $this->parsePath($path, $defaultLevel);
        $key = Str::limit(mb_strtolower(implode('|', [$parsed['level'], $parsed['code'], $parsed['name']])), 255, '');
        $disk = config('filesystems.default', 'local');
        $storedPath = $file->storeAs("plan-sheets/project-{$project->id}", Str::uuid().'.pdf', [
            'disk' => $disk,
            'visibility' => 'private',
        ]);

        return DB::transaction(function () use ($project, $user, $file, $path, $parsed, $key, $disk, $storedPath, $source, $modified) {
            $sheet = PlanSheet::create([
                ...$parsed,
                'project_id' => $project->id,
                'sheet_key' => $key,
                'revision' => (PlanSheet::withTrashed()->where('project_id', $project->id)->where('sheet_key', $key)->max('revision') ?? 0) + 1,
                'disk' => $disk,
                'path' => $storedPath,
                'original_name' => Str::limit(basename(str_replace('\\', '/', $path)), 180, ''),
                'size_bytes' => (int) $file->getSize(),
                'source_path' => $source,
                'source_modified' => $modified,
                'uploaded_by' => $user->id,
            ]);
            $this->dropReplacedDrafts($sheet);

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
                ->update(['approved_at' => null]);

            $sheet->refresh()->update(['approved_at' => now(), 'approved_by' => $user->id]);
            $this->logger->log('sheet_approved', $sheet, $this->logLabel($sheet), null, ['revision' => $sheet->revision], $sheet->project_id);
        });
    }

    public function withdraw(PlanSheet $sheet): void
    {
        $sheet->update(['approved_at' => null]);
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

    /**
     * A draft nobody ever approved has no value once a newer one arrives, and its PDF only takes up storage.
     * approved_by outlives approved_at, so every revision that reached the site is kept.
     */
    protected function dropReplacedDrafts(PlanSheet $latest): void
    {
        PlanSheet::where('project_id', $latest->project_id)
            ->where('sheet_key', $latest->sheet_key)
            ->where('revision', '<', $latest->revision)
            ->whereNull('approved_by')
            ->get()
            ->each(function (PlanSheet $draft) {
                $draft->delete();
                DB::afterCommit(fn () => Storage::disk($draft->disk)->delete($draft->path));
            });
    }

    protected function logLabel(PlanSheet $sheet): string
    {
        return "{$sheet->label()} · {$sheet->level} · rev. {$sheet->revision}";
    }
}
