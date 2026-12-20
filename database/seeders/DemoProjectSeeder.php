<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Project;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ProjectActions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoProjectSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'francis@planos.local'],
            [
                'name' => 'Francis Arquitecto',
                'password' => Hash::make('Francis2026!'),
                'preferences' => [
                    'theme' => 'light',
                    'quick_flow' => true,
                    'sidebar_collapsed' => false,
                    'default_custom_fields' => [
                        ['id' => 'area_m2', 'label' => 'Área construcción (m²)', 'type' => 'numero', 'value' => '245'],
                        ['id' => 'enlace_drive', 'label' => 'Carpeta CAD / Drive', 'type' => 'enlace', 'value' => ''],
                    ],
                ],
            ]
        );

        $existing = Project::where('user_id', $user->id)
            ->where('name', 'Proyecto Demo — Francis Planos 2026')
            ->first();

        if ($existing) {
            return;
        }

        /** @var ProjectActions $actions */
        $actions = app(ProjectActions::class);
        /** @var ActivityLogger $logger */
        $logger = app(ActivityLogger::class);

        $project = $actions->createFromMasterTemplate($user, [
            'name' => 'Proyecto Demo — Francis Planos 2026',
            'client_name' => 'Residencia Familia Romero',
            'location' => 'San Salvador, El Salvador',
            'base_scale' => '1:50',
            'due_date' => now()->addDays(18)->toDateString(),
            'responsible' => 'Francis Arquitecto',
            'revision' => 'Rev. 2',
            'status' => 'en_progreso',
            'notes_markdown' => "### Notas críticas\n- Unificar **NPT** en todas las láminas antes de ploteo final.\n- Confirmar color azul `0,63,255` para acotaciones y `0,0,255` para agua potable (AP).",
            'custom_fields' => [
                ['id' => 'area_m2', 'label' => 'Área construcción (m²)', 'type' => 'numero', 'value' => '245'],
                ['id' => 'permiso', 'label' => 'Estado permiso municipal', 'type' => 'texto', 'value' => 'En revisión técnica'],
                ['id' => 'enlace_cad', 'label' => 'Repositorio DWG', 'type' => 'enlace', 'value' => 'https://example.com/planos-dwg'],
            ],
        ]);

        // Seed realistic mixed progress across phases
        $project->load('phases.tasks');
        $completionByCode = [
            'MEMBRETE' => 1.0,
            'ARQUITECTONICO' => 1.0,
            'ELE SECCIONES' => 0.78,
            'FUNDACIONES' => 0.68,
            'MODU' => 0.55,
            'ENTREPISOS' => 0.35,
            'ACABADOS' => 0.25,
            'ACOTACIONES' => 0.85,
            'ELECTRICO' => 0.4,
            'HIDRAULICA' => 0.2,
            'ENCIELADOS' => 0.0,
            'EST TECH' => 0.1,
            'CONJUNTOS' => 0.0,
        ];

        $sampleTaskForNote = null;

        foreach ($project->phases as $phase) {
            $ratio = $completionByCode[$phase->code] ?? 0.0;
            $count = $phase->tasks->count();
            $toComplete = (int) round($count * $ratio);

            foreach ($phase->tasks->take($toComplete) as $task) {
                $task->update([
                    'is_completed' => true,
                    'completed_at' => now()->subHours(rand(2, 72)),
                ]);
            }

            if ($phase->code === 'MODU') {
                $sampleTaskForNote = $phase->tasks->skip(2)->first();
            }
        }

        if ($sampleTaskForNote) {
            $sampleTaskForNote->update([
                'priority' => 'critica',
                'notes_markdown' => "Revisar **refuerzos verticales**:\n- Rojo `165,0,0` a altura de ventana o puerta.\n- Azul `0,63,255` altura completa de pared.",
            ]);

            $comment = Comment::create([
                'user_id' => $user->id,
                'commentable_type' => $sampleTaskForNote::class,
                'commentable_id' => $sampleTaskForNote->id,
                'tag' => 'revision',
                'body' => 'Se verificó en plano MODU el contraste entre refuerzos rojos (165,0,0) y azules (0,63,255). Pendiente visto bueno estructural.',
            ]);

            $logger->log(
                action: 'comment_added',
                subject: $comment,
                subjectLabel: $sampleTaskForNote->title,
                newValues: ['tag' => 'revision', 'body' => $comment->body],
                projectId: $project->id,
                userId: $user->id,
            );
        }

        // Also create a second project to showcase multi-project dashboard
        $secondProject = $actions->createFromMasterTemplate($user, [
            'name' => 'Oficinas Torre Norte — Nivel 3',
            'client_name' => 'Inversiones Norte S.A.',
            'location' => 'Santa Elena',
            'base_scale' => '1:75',
            'due_date' => now()->addDays(5)->toDateString(),
            'responsible' => 'Francis Arquitecto',
            'revision' => 'Rev. 1',
            'status' => 'en_revision',
        ]);

        foreach ($secondProject->phases()->with('tasks')->get()->take(3) as $p) {
            foreach ($p->tasks as $t) {
                $t->update(['is_completed' => true, 'completed_at' => now()->subDay()]);
            }
        }

        if ($this->command) {
            $this->command->info('Demo user: francis@planos.local / Francis2026!');
        }
    }
}
