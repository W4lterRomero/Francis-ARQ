<?php

namespace Tests\Feature;

use App\Livewire\SiteOfficePage;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\PlanSheet;
use App\Models\Project;
use App\Models\SiteOperation;
use App\Models\SitePin;
use App\Models\User;
use App\Services\PlanSheetActions;
use App\Services\ProjectActions;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SitePageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    private int $clock = 1000;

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

    public function test_approved_sheet_cannot_be_deleted_but_a_draft_can(): void
    {
        $sheet = $this->uploadSheet();
        $office = Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $sheet->id);

        $office->call('deleteSheet', $sheet->id);
        $this->assertModelExists($sheet);
        Storage::disk($sheet->disk)->assertExists($sheet->path);

        $office->call('withdrawSheet', $sheet->id)->call('deleteSheet', $sheet->id);
        $this->assertSoftDeleted($sheet);
        Storage::disk($sheet->disk)->assertMissing($sheet->path);
    }

    public function test_rejects_a_file_that_is_not_a_pdf(): void
    {
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])
            ->set('sheetFile', UploadedFile::fake()->create('10 Electrico.pdf', 1, 'text/html'))
            ->call('storeSheet', '10 Electrico.pdf', 1000)
            ->assertHasErrors('sheetFile');

        $this->assertSame(0, PlanSheet::count());
    }

    public function test_other_users_and_guests_cannot_reach_the_site_or_its_sheets(): void
    {
        $sheet = $this->uploadSheet();
        $urls = [route('site.show', $this->project), route('site.data', $this->project), route('site.office', $this->project), route('site.report', $this->project), route('plan-sheets.show', $sheet)];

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

    public function test_connected_folder_only_sends_what_changed(): void
    {
        $path = 'CASA N1_HOJAS/10 Electrico.pdf';
        $sheet = $this->uploadSheet($path, 5000);
        $office = Livewire::test(SiteOfficePage::class, ['project' => $this->project]);
        $pending = function (int $modified) use ($office, $path): array {
            // The same file, seen from the house folder instead of its own.
            return $office->call('changedFiles', [['path' => "Casa/{$path}", 'modified' => $modified]])->effects['returns'][0];
        };

        $this->assertSame([], $pending(5000));
        $this->assertSame(["Casa/{$path}"], $pending(6000));

        $office->call('deleteSheet', $sheet->id);
        $this->assertSame([], $pending(5000), 'A deleted draft must not come back by itself');

        $this->uploadSheet($path, 5000);
        $this->assertSame(1, PlanSheet::withTrashed()->count());
    }

    public function test_replaced_drafts_free_their_storage_but_revisions_used_on_site_are_kept(): void
    {
        $used = $this->uploadSheet();
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $used->id)->call('withdrawSheet', $used->id);
        $draft = $this->uploadSheet();
        $latest = $this->uploadSheet();

        $this->assertSame(3, $latest->revision);
        $this->assertSoftDeleted($draft);
        Storage::disk($draft->disk)->assertMissing($draft->path);
        Storage::disk($used->disk)->assertExists($used->path);
        Storage::disk($latest->disk)->assertExists($latest->path);
    }

    public function test_site_only_gets_the_approved_revision(): void
    {
        $revisions = fn (): array => $this->getJson(route('site.data', $this->project))->assertOk()->json('sheets.*.revision');
        $first = $this->uploadSheet();
        $this->assertSame([], $revisions());

        $office = Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $first->id);
        $second = $this->uploadSheet();
        $this->assertSame([1], $revisions());

        $office->call('approveSheet', $second->id);
        $this->assertSame([2], $revisions());

        // Withdrawing the current revision must not bring the outdated one back.
        $office->call('withdrawSheet', $second->id);
        $this->assertSame([], $revisions());
    }

    public function test_progress_is_weighted_validated_and_reversible(): void
    {
        $heavy = $this->project->siteItems()->create(['name' => 'Paredes', 'weight' => 3]);
        $this->project->siteItems()->create(['name' => 'Techo', 'weight' => 1]);

        $this->record('progress', ['item_id' => $heavy->id, 'progress' => 50])->assertNoContent();
        $this->assertSame(37.5, $this->project->siteProgress());

        $this->record('progress', ['item_id' => $heavy->id, 'progress' => 60])->assertUnprocessable();
        $this->assertSame(50, $heavy->fresh()->progress);

        app(ProjectActions::class)->revertLog(ActivityLog::where('subject_id', $heavy->id)->where('action', 'updated')->firstOrFail());
        $this->assertSame(0, $heavy->fresh()->progress);
    }

    public function test_item_can_be_marked_and_unmarked_as_blocked(): void
    {
        $item = $this->project->siteItems()->create(['name' => 'Techo']);

        $this->record('blocked', ['item_id' => $item->id, 'reason' => 'Falta lámina'])->assertNoContent();
        $this->assertSame('Falta lámina', $item->fresh()->blocked_reason);

        $this->record('blocked', ['item_id' => $item->id, 'reason' => ''])->assertNoContent();
        $this->assertNull($item->fresh()->blocked_reason);
    }

    public function test_repeating_an_upload_after_a_lost_answer_changes_nothing(): void
    {
        $item = $this->project->siteItems()->create(['name' => 'Paredes']);
        $uuid = (string) Str::uuid();

        $this->record('photo', ['item_id' => $item->id, 'photo' => $this->png()], $uuid)->assertNoContent();
        $this->record('photo', ['item_id' => $item->id, 'photo' => $this->png()], $uuid)->assertNoContent();

        $this->assertSame(1, Attachment::count());
    }

    public function test_photo_is_private_and_linked_to_its_item(): void
    {
        $item = $this->project->siteItems()->create(['name' => 'Paredes', 'sheet_code' => '05']);
        $this->record('photo', ['item_id' => $item->id, 'photo' => $this->png()])->assertNoContent();
        $this->record('photo', ['item_id' => $item->id, 'photo' => UploadedFile::fake()->create('x.png', 1, 'text/html')])->assertUnprocessable();

        $photo = Attachment::sole();
        $this->assertTrue($photo->attachable->is($item));
        $this->get(route('attachments.show', $photo))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('attachments.show', $photo))->assertForbidden();
    }

    public function test_pin_with_photo_follows_the_sheet_to_its_next_revision(): void
    {
        $first = $this->uploadSheet();
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $first->id);
        $pin = (string) Str::uuid();
        $data = ['pin' => $pin, 'sheet_id' => $first->id, 'page' => 1, 'x' => 0.25, 'y' => 0.5, 'body' => 'Tubería cruzada', 'responsible' => 'Fontanero'];

        $this->record('pin', [...$data, 'x' => 1.5])->assertUnprocessable();
        $this->record('pin', $data)->assertNoContent();
        $this->record('photo', ['pin' => $pin, 'photo' => $this->png()])->assertNoContent();

        $second = $this->uploadSheet();
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('approveSheet', $second->id);
        $snapshot = $this->getJson(route('site.data', $this->project))->json();
        $this->assertSame($snapshot['sheets'][0]['sheet_key'], $snapshot['pins'][0]['sheet_key']);
        $this->assertCount(1, $snapshot['pins'][0]['photos']);

        $this->record('pin_state', ['pin' => $pin, 'closed' => 1])->assertNoContent();
        $this->assertNotNull(SitePin::sole()->closed_at);
        $this->record('pin_state', ['pin' => $pin, 'closed' => 0])->assertNoContent();
        $this->assertNull(SitePin::sole()->closed_at);
    }

    public function test_records_of_another_project_or_user_cannot_be_reached(): void
    {
        $sheet = $this->uploadSheet();
        $item = $this->project->siteItems()->create(['name' => 'Ajena']);
        $pin = $this->project->sitePins()->create(['uuid' => (string) Str::uuid(), 'sheet_key' => $sheet->sheet_key, 'page' => 1, 'x' => 0.5, 'y' => 0.5, 'body' => 'Ajeno', 'created_by' => $this->owner->id]);
        $calls = [
            ['progress', ['item_id' => $item->id, 'progress' => 100]],
            ['blocked', ['item_id' => $item->id, 'reason' => 'x']],
            ['pin', ['pin' => (string) Str::uuid(), 'sheet_id' => $sheet->id, 'page' => 1, 'x' => 0.5, 'y' => 0.5, 'body' => 'x']],
            ['pin_state', ['pin' => $pin->uuid, 'closed' => 1]],
            ['photo', ['pin' => $pin->uuid, 'photo' => $this->png()]],
        ];

        $other = Project::create(['user_id' => $this->owner->id, 'name' => 'Otra casa']);
        foreach ($calls as [$type, $data]) {
            $this->record($type, $data, project: $other)->assertNotFound();
        }

        $this->actingAs(User::factory()->create());
        foreach ($calls as [$type, $data]) {
            $this->record($type, $data)->assertForbidden();
        }
        $this->assertSame(0, $item->fresh()->progress);
        $this->assertSame(0, SiteOperation::count(), 'A refused change must not be remembered as done');
    }

    public function test_work_done_offline_is_reported_on_the_day_it_happened(): void
    {
        config(['app.site_timezone' => 'America/El_Salvador']);
        $item = $this->project->siteItems()->create(['name' => 'Paredes']);
        $this->travelTo('2027-01-08 15:00:00');
        // 20:00 on the 5th in El Salvador is already the 6th in UTC; the tablet found internet on the 8th.
        $at = CarbonImmutable::parse('2027-01-06 02:00:00');
        $this->record('progress', ['item_id' => $item->id, 'progress' => 25], at: $at);
        $this->record('progress', ['item_id' => $item->id, 'progress' => 50], at: $at->addMinute());
        $this->record('photo', ['item_id' => $item->id, 'photo' => $this->png()], at: $at);

        $report = fn (string $day) => $this->get(route('site.report', [$this->project, 'fecha' => $day]))->assertOk();
        $report('2027-01-05')->assertSee('Paredes: de 0% a 50%')->assertSee('<figure>', false);
        $report('2027-01-06')->assertSee('No se registró actividad');
        $report('2027-01-08')->assertSee('No se registró actividad');
    }

    public function test_client_link_shows_progress_and_photos_only_until_removed(): void
    {
        $sheet = $this->uploadSheet();
        $item = $this->project->siteItems()->create(['name' => 'Paredes', 'progress' => 50, 'blocked_reason' => 'Falta pago']);
        $this->record('photo', ['item_id' => $item->id, 'photo' => $this->png()]);
        $pin = (string) Str::uuid();
        $this->record('pin', ['pin' => $pin, 'sheet_id' => $sheet->id, 'page' => 1, 'x' => 0.5, 'y' => 0.5, 'body' => 'Muro torcido']);
        $this->record('photo', ['pin' => $pin, 'photo' => $this->png()]);
        [$itemPhoto, $pinPhoto] = Attachment::orderBy('id')->get()->all();

        $office = Livewire::test(SiteOfficePage::class, ['project' => $this->project])->call('createClientLink');
        $token = $this->project->fresh()->client_token;
        auth()->logout();

        $this->get(route('client.show', $token))->assertOk()->assertSee('Paredes')->assertSee('50%')->assertDontSee('Falta pago')->assertDontSee('Muro torcido')->assertDontSee('Electrico');
        $this->get(route('client.photo', [$token, $itemPhoto]))->assertOk();
        $this->get(route('client.photo', [$token, $pinPhoto]))->assertNotFound();
        $this->get(route('client.show', 'otro'))->assertNotFound();

        $this->actingAs($this->owner);
        $this->assertStringNotContainsString($token, $this->get(route('exports.project.json', $this->project))->getContent());
        $office->call('removeClientLink');
        $this->get(route('client.show', $token))->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function record(string $type, array $data, ?string $uuid = null, ?Project $project = null, ?CarbonImmutable $at = null): TestResponse
    {
        return $this->post(route('site.store', $project ?? $this->project), [
            'uuid' => $uuid ?? (string) Str::uuid(), 'type' => $type, 'at' => ($at ?? CarbonImmutable::now())->getTimestampMs(), ...$data,
        ], ['Accept' => 'application/json']);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('pared.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function uploadSheet(string $path = 'CASA N1_HOJAS/10 Electrico.pdf', ?int $modified = null): PlanSheet
    {
        Livewire::test(SiteOfficePage::class, ['project' => $this->project])
            ->set('sheetFile', UploadedFile::fake()->createWithContent('hoja.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"))
            ->call('storeSheet', $path, $modified ?? ++$this->clock)
            ->assertHasNoErrors();

        return PlanSheet::withTrashed()->latest('id')->firstOrFail();
    }
}
