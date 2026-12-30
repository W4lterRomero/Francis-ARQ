<?php

namespace Tests\Feature;

use App\Livewire\SiteOfficePage;
use App\Livewire\SitePage;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\PlanSheet;
use App\Models\Project;
use App\Models\User;
use App\Services\PlanSheetActions;
use App\Services\ProjectActions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SitePageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake(config('filesystems.default'));

        $this->owner = User::factory()->create();
        $this->project = Project::create(['user_id' => $this->owner->id, 'name' => 'Casa de prueba']);
        $this->actingAs($this->owner);
    }

    public static function publishedPaths(): array
    {
        return [
            'single level folder' => ['CASA N2_HOJAS/10 Electrico.pdf', '10', 'Electrico', 'Nivel 2'],
            'level folder on Windows' => ['CASA NIVEL 3_HOJAS\\06 Fundaciones.pdf', '06', 'Fundaciones', 'Nivel 3'],
            'dropped file uses the chosen level' => ['02 Arquitectonica.pdf', '02', 'Arquitectonica', 'Sótano'],
            'folder that only resembles a level' => ['CASA GERSON 2_HOJAS/01 General.pdf', '01', 'General', 'Sótano'],
            'merged levels' => ['CASA N1_HOJAS/NIVELES 02 Arquitectonica.pdf', '02', 'Arquitectonica', 'Varios niveles'],
            'sheet without number' => ['PV Puertas y ventanas.pdf', null, 'PV Puertas y ventanas', 'Sótano'],
        ];
    }

    #[DataProvider('publishedPaths')]
    public function test_reads_code_name_and_level_from_arqinterno_paths(string $path, ?string $code, string $name, string $level): void
    {
        $this->assertSame(
            ['code' => $code, 'name' => $name, 'level' => $level],
            app(PlanSheetActions::class)->parsePath($path, 'Sótano'),
        );
    }

    public function test_site_only_shows_the_approved_revision(): void
    {
        $first = $this->uploadSheet();
        Livewire::test(SitePage::class, ['project' => $this->project])->assertDontSee('Electrico');

        $office = Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $first->id);
        Livewire::test(SitePage::class, ['project' => $this->project])->assertSee('Electrico')->assertSee('Rev. 1');

        $second = $this->uploadSheet();
        $this->assertSame(2, $second->revision);
        Livewire::test(SitePage::class, ['project' => $this->project])->assertSee('Rev. 1')->assertDontSee('Rev. 2');

        $office->call('approveSheet', $second->id);
        Livewire::test(SitePage::class, ['project' => $this->project])->assertSee('Rev. 2')->assertDontSee('Rev. 1');

        // Withdrawing the current revision must not bring the outdated one back.
        $office->call('withdrawSheet', $second->id);
        Livewire::test(SitePage::class, ['project' => $this->project])->assertDontSee('Electrico');
    }

    public function test_approved_sheet_cannot_be_deleted_but_a_draft_can(): void
    {
        $sheet = $this->uploadSheet();
        $office = Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $sheet->id);

        $office->call('deleteSheet', $sheet->id);
        $this->assertModelExists($sheet);
        Storage::disk($sheet->disk)->assertExists($sheet->path);

        $office->call('withdrawSheet', $sheet->id)->call('deleteSheet', $sheet->id);
        $this->assertModelMissing($sheet);
        Storage::disk($sheet->disk)->assertMissing($sheet->path);
    }

    public function test_rejects_a_file_that_is_not_a_pdf(): void
    {
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])
            ->set('sheetFile', UploadedFile::fake()->create('10 Electrico.pdf', 1, 'text/html'))
            ->call('storeSheet', '10 Electrico.pdf')
            ->assertHasErrors('sheetFile');

        $this->assertSame(0, PlanSheet::count());
    }

    public function test_progress_is_weighted_validated_and_reversible(): void
    {
        $heavy = $this->project->siteItems()->create(['name' => 'Paredes', 'weight' => 3]);
        $this->project->siteItems()->create(['name' => 'Techo', 'weight' => 1]);
        $page = Livewire::test(SitePage::class, ['project' => $this->project]);

        $page->call('setProgress', $heavy->id, 50);
        $this->assertSame(37.5, $this->project->siteProgress());

        $page->call('setProgress', $heavy->id, 60);
        $this->assertSame(50, $heavy->fresh()->progress);

        app(ProjectActions::class)->revertLog(ActivityLog::where('subject_id', $heavy->id)->where('action', 'updated')->firstOrFail());
        $this->assertSame(0, $heavy->fresh()->progress);
    }

    public function test_item_can_be_marked_and_unmarked_as_blocked(): void
    {
        $item = $this->project->siteItems()->create(['name' => 'Techo']);
        $page = Livewire::test(SitePage::class, ['project' => $this->project]);

        $page->call('setBlocked', $item->id, 'Falta lámina');
        $this->assertSame('Falta lámina', $item->fresh()->blocked_reason);

        $page->call('setBlocked', $item->id, '  ');
        $this->assertNull($item->fresh()->blocked_reason);
    }

    public function test_photo_is_private_and_linked_to_its_item(): void
    {
        $item = $this->project->siteItems()->create(['name' => 'Paredes', 'sheet_code' => '05']);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        Livewire::test(SitePage::class, ['project' => $this->project])
            ->set('photo', UploadedFile::fake()->createWithContent('pared.png', $png))
            ->call('savePhoto', $item->id)
            ->assertHasNoErrors();

        $photo = Attachment::sole();
        $this->assertTrue($photo->attachable->is($item));
        $this->get(route('attachments.show', $photo))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('attachments.show', $photo))->assertForbidden();
    }

    public function test_other_users_and_guests_cannot_reach_the_site_or_its_sheets(): void
    {
        $sheet = $this->uploadSheet();
        $urls = [route('site.show', $this->project), route('site.office', $this->project), route('plan-sheets.show', $sheet)];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->create());
        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }

        auth()->logout();
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_items_of_another_project_cannot_be_changed(): void
    {
        $other = Project::create(['user_id' => $this->owner->id, 'name' => 'Otra casa']);
        $item = $other->siteItems()->create(['name' => 'Ajena']);

        Livewire::test(SitePage::class, ['project' => $this->project])->call('setProgress', $item->id, 100)->assertNotFound();
        $this->assertSame(0, $item->fresh()->progress);
    }

    private function uploadSheet(string $path = 'CASA N1_HOJAS/10 Electrico.pdf'): PlanSheet
    {
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])
            ->set('sheetFile', UploadedFile::fake()->createWithContent('hoja.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"))
            ->call('storeSheet', $path)
            ->assertHasNoErrors();

        return PlanSheet::latest('id')->firstOrFail();
    }
}
