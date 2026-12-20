<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\CadColorStandard;
use App\Models\Comment;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskTemplate;
use App\Models\User;
use App\Services\ProjectActions;
use App\Support\SafeMarkdown;
use Database\Seeders\CadStandardSeeder;
use Database\Seeders\TemplateChecklistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class FrancisPlanosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CadStandardSeeder::class, TemplateChecklistSeeder::class]);
    }

    public function test_health_check_and_auth_routes_work(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/')->assertRedirect('/login');

        config()->set('app.allow_registration', false);
        $this->get('/register')->assertForbidden();

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/')->assertOk();
        $this->get('/logs')->assertOk();
        $this->get('/papelera')->assertOk();
        $this->get('/estandares-cad')->assertOk();
        $this->get('/plantilla-maestra')->assertOk();
        $this->get('/finanzas')->assertOk()->assertSee('Próximamente');
    }

    public function test_seeders_are_idempotent_with_exact_counts(): void
    {
        $this->seed([CadStandardSeeder::class, TemplateChecklistSeeder::class]);

        $this->assertSame(7, CadColorStandard::count());
        $this->assertSame(13, PhaseTemplate::count());
        $this->assertSame(142, TaskTemplate::count());
    }

    public function test_project_cloning_and_owner_policy_enforcement(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $project = app(ProjectActions::class)->createFromMasterTemplate($owner, [
            'name' => 'Residencia Test',
            'client_name' => 'Cliente A',
        ]);

        $this->assertSame(13, $project->phases()->count());
        $this->assertSame(142, $project->tasks()->count());

        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($other)->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($other)->get(route('exports.project.json', $project))->assertForbidden();
    }

    public function test_toggle_bulk_toggle_progress_and_append_only_undo(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $actions = app(ProjectActions::class);

        $project = $actions->createFromMasterTemplate($user, ['name' => 'Casa Verde']);
        $phase = $project->phases()->first();
        $task = $phase->tasks()->first();

        $log = $actions->toggleTask($task, true);
        $this->assertTrue($task->fresh()->is_completed);
        $this->assertTrue($log->is_reversible);

        $revert = $actions->revertLog($log);
        $this->assertTrue($revert['ok']);
        $this->assertFalse($task->fresh()->is_completed);
        $this->assertSame('reverted', $revert['log']->action);
        $this->assertSame($log->id, $revert['log']->reverted_log_id);

        // Bulk toggle phase with batch_uuid
        $batchUuid = $actions->togglePhase($phase, true);
        $this->assertNotNull($batchUuid);
        $this->assertSame($phase->tasks()->count(), $phase->tasks()->where('is_completed', true)->count());

        $bulkLog = ActivityLog::where('batch_uuid', $batchUuid)->where('action', 'bulk_toggled')->firstOrFail();
        $actions->revertLog($bulkLog);
        $this->assertSame(0, $phase->tasks()->where('is_completed', true)->count());
    }

    public function test_activity_log_is_strictly_append_only_and_persists_after_trash(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $project = app(ProjectActions::class)->createFromMasterTemplate($user, ['name' => 'Torre Log']);
        $task = $project->tasks()->first();
        $log = app(ProjectActions::class)->toggleTask($task, true);

        $this->expectException(RuntimeException::class);
        $log->update(['subject_label' => 'hacked']);
    }

    public function test_activity_log_blocks_deletion_and_survives_task_trash_and_restore(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $project = app(ProjectActions::class)->createFromMasterTemplate($user, ['name' => 'Persistencia']);
        $task = $project->tasks()->first();
        $log = app(ProjectActions::class)->toggleTask($task, true);

        $task->delete();
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id]);

        $task->restore();
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id]);

        $this->expectException(RuntimeException::class);
        $log->delete();
    }

    public function test_comments_private_s3_attachment_and_markdown_xss_strip(): void
    {
        Storage::fake('s3');

        $user = User::factory()->create();
        $other = User::factory()->create();
        $project = app(ProjectActions::class)->createFromMasterTemplate($user, ['name' => 'Adjuntos S3']);
        $task = $project->tasks()->first();

        $comment = Comment::create([
            'user_id' => $user->id,
            'commentable_type' => ProjectTask::class,
            'commentable_id' => $task->id,
            'tag' => 'obra',
            'body' => 'Revisado en campo.',
        ]);
        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'tag' => 'obra']);

        Storage::disk('s3')->put('attachments/test.webp', 'fake-image-bytes', ['visibility' => 'private']);

        $att = Attachment::create([
            'user_id' => $user->id,
            'attachable_type' => ProjectTask::class,
            'attachable_id' => $task->id,
            'disk' => 's3',
            'path' => 'attachments/test.webp',
            'original_name' => 'test.webp',
            'mime_type' => 'image/webp',
            'size_bytes' => 16,
        ]);

        // Another user cannot view private attachment
        $this->actingAs($other)->get(route('attachments.download', $att))->assertForbidden();
        // Owner can download
        $this->actingAs($user)->get(route('attachments.download', $att))->assertOk();

        // Markdown XSS sanitization
        $html = SafeMarkdown::render("<script>alert(1)</script>\n\n**Ok** [bad](javascript:alert(1))");
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<strong>Ok</strong>', $html);
    }
}
