<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Policies\AttachmentPolicy;
use App\Policies\LogPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Carbon\Carbon::setLocale('es');

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectTask::class, TaskPolicy::class);
        Gate::policy(Attachment::class, AttachmentPolicy::class);
        Gate::policy(ActivityLog::class, LogPolicy::class);
    }
}
