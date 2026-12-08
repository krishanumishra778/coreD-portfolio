<?php

namespace App\CoreD;

use App\CoreD\Console\AlertsCommand;
use App\CoreD\Console\ImportFormspreeCommand;
use App\CoreD\Console\RequirementsCleanupCommand;
use App\CoreD\Console\RequirementsScanCommand;
use App\CoreD\Console\SeedDemoCommand;
use App\CoreD\Console\SmokeCommand;
use App\CoreD\Console\ShellAuditCommand;
use App\CoreD\Services\AdminShell;
use App\CoreD\Services\FollowUpService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CoreDServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/Config/cored.php', 'cored');
        $this->mergeConfigFrom(__DIR__.'/Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(__DIR__.'/Config/acl.php', 'acl');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/Resources/views', 'cored');
        $this->loadRoutesFrom(__DIR__.'/Routes/api.php');

        Route::middleware(['web', 'admin_locale', 'user'])
            ->prefix(config('app.admin_path'))
            ->group(__DIR__.'/Routes/admin.php');

        $this->bootBranding();

        // Lead page: link back to the requirement brief(s) that created or relate to the lead (same permission + record scope).
        Event::listen('admin.leads.view.title.after', static function ($manager): void {
            $manager->addTemplate('cored::admin.requirements.lead-panel');
        });

        // Marking a follow-up activity done (lead page, Activities list or Follow-ups page) moves the lead New -> Follow Up.
        Event::listen('activity.update.after', static fn ($activity) => app(FollowUpService::class)->whenDone($activity));

        if ($this->app->runningInConsole()) {
            $this->commands([SeedDemoCommand::class, SmokeCommand::class, ImportFormspreeCommand::class, AlertsCommand::class, RequirementsCleanupCommand::class, RequirementsScanCommand::class, ShellAuditCommand::class]);
        }
        $this->app->booted(static function ($app) {
            $schedule = $app->make(Schedule::class);
            $schedule->command('cored:alerts')->everyFiveMinutes()->withoutOverlapping();
            $schedule->command('cored:requirements-cleanup')->hourly()->withoutOverlapping();
            $schedule->command('cored:requirements-scan')->everyFiveMinutes()->withoutOverlapping();
        });
    }

    /**
     * CoreDhristi look for the CRM admin. Uses Krayin's own extension points only (view-render events, config),
     * so no upstream file is edited and upgrades stay clean.
     */
    private function bootBranding(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Routes/brand.php');

        // Name used for logo alt text, page titles and e-mail footers.
        config(['app.name' => config('cored.brand.name', 'CoreDhristi')]);

        // Theme CSS, favicon and title suffix: the admin layout fires admin.layout.head.after, the login/reset layout admin.layout.head.
        $inject = static function ($manager): void {
            $manager->addTemplate('cored::branding.head');
        };
        Event::listen('admin.layout.head.after', $inject);
        Event::listen('admin.layout.head', $inject);

        // Top navigation shell (header + mega-menu + drawer) in place of the stock header and left sidebar.
        // Registered after every provider has booted, because it extends the component path Krayin registers.
        $this->app->booted(static fn () => AdminShell::register());

        // Help & Resources page content.
        config(['support' => require __DIR__.'/Config/support.php']);

        // Default footer text (an admin can still override it in Configuration).
        $sections = config('core_config');
        if (is_array($sections)) {
            foreach ($sections as $i => $section) {
                if (($section['key'] ?? null) !== 'general.settings.footer') {
                    continue;
                }
                foreach ($section['fields'] ?? [] as $j => $field) {
                    if (($field['name'] ?? null) === 'label') {
                        $sections[$i]['fields'][$j]['default'] = config('cored.brand.footer_label');
                    }
                }
            }
            config(['core_config' => $sections]);
        }
    }
}
