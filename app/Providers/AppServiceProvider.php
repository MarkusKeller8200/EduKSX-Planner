<?php

namespace App\Providers;

use App\Calendar\CalendarReader;
use App\Data\PlannerTables;
use App\Models\User;
use App\Support\DatabaseSchema;
use App\Support\Organization;
use App\Support\PlannerSettings;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Settings\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CalendarReader::class);
        $this->app->afterResolving(Settings::class, fn (Settings $settings) => PlannerSettings::define($settings));
    }

    public function boot(): void
    {
        PlannerTables::register();
        // Nach dem Zurückspielen einer Sicherung verschwinden gelöschte Konten wieder (Löschregister)
        ErasureRegister::targets('account', ['users.id', 'auth_passkeys.account_id', 'calendar_subscriptions.created_by_id']);
        Abilities::registerGates(fn (mixed $user): array => $user instanceof User && $user->organization_id === Organization::id() ? $user->roleNames() : []);
        Model::preventLazyLoading(! $this->app->isProduction());

        // Das Schema «planner» muss vor der ersten Migration bestehen
        Event::listen(function (CommandStarting $event): void {
            if (in_array($event->command, ['migrate', 'migrate:fresh', 'migrate:refresh', 'db:wipe'], true)) {
                DatabaseSchema::ensure();
            }
        });

        RateLimiter::for('passkey', fn (Request $request): array => [
            Limit::perMinute(20)->by('passkey:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);

        // Kalender-Abos: je Adresse des Abrufs und für die ganze Instanz begrenzt (Token sind nicht erratbar)
        RateLimiter::for('subscription', fn (Request $request): array => [
            Limit::perMinute(30)->by('subscription:'.$request->ip()),
            Limit::perMinute(600)->by('subscription-all'),
        ]);
    }
}
