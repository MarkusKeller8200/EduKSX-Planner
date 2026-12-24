<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AppVersion;
use App\Support\PlannerSettings;
use Closure;
use EduKSX\Core\Access\Abilities;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /** Seiten mit Anmeldung nie zwischenspeichern: Nach dem Abmelden zeigte «Zurück» sonst die alte Seite. */
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;
        $response = parent::handle($request, $next);
        if ($signedIn && ($response->headers->has('X-Inertia') || str_starts_with((string) $response->headers->get('Content-Type'), 'text/html'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Nur Anzeigename, Rolle und Rechte; keine weiteren Kontodaten an die Oberfläche
            'auth' => $user instanceof User ? [
                'user' => ['name' => $user->name, 'role' => $user->roleLabel()],
                'can' => array_map(fn (string $ability): bool => Gate::forUser($user)->allows($ability), array_combine(array_keys(Abilities::all()), array_keys(Abilities::all()))),
            ] : null,
            // Öffentliche Seiten nennen die Schule nicht
            'school' => $user instanceof User ? fn (): string => app(Settings::class)->string(PlannerSettings::SCHOOL_NAME) : null,
            'flash' => ['status' => $request->hasSession() ? $request->session()->get('status') : null],
            'footer' => fn (): array => self::footer(),
        ];
    }

    /**
     * Angaben für `AppFooter` aus `@eduksx/ui`: Version, Pflichtlinks und der Quellcode der laufenden Version
     * (AGPL-3.0 §13): Commit des Images, sonst Tag der Version.
     *
     * @return array<string, mixed>
     */
    public static function footer(): array
    {
        $current = AppVersion::current();
        $repository = rtrim((string) config('planner.footer.repository'), '/');
        $build = strtolower(trim((string) config('planner.footer.build')));
        $ref = preg_match('/^[0-9a-f]{7,40}$/', $build) === 1 ? $build : 'v'.AppVersion::release();
        $optional = fn (string $key): ?string => trim((string) config('planner.footer.'.$key)) ?: null;

        return [
            'version' => $current['version'],
            'stage' => $current['stage'],
            'build' => $current['stage'] === 'stabil' ? null : $current['build'],
            'versionHref' => '/versionen',
            'helpHref' => '/hilfe',
            'privacyHref' => '/datenschutz',
            'legalHref' => '/rechtliches',
            'sourceUrl' => $repository.'/tree/'.$ref,
            'issuesUrl' => $optional('issues'),
            'projectPageUrl' => $optional('project_page'),
            'sponsorUrl' => $optional('sponsor'),
        ];
    }
}
