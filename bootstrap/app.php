<?php

use App\Http\Errors\NotFoundPage;
use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\DatabaseErrors;
use EduKSX\Core\Http\Middleware\SessionTimeout;
use EduKSX\Core\Http\Problem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hinter einem Reverse Proxy (Traefik, Caddy) im privaten Netz: HTTPS und Client-IP aus seinen Kopfzeilen.
        // Direkte Anfragen aus dem Internet können ihre Adresse so nicht fälschen (Zählung der Anmeldeversuche).
        $middleware->trustProxies(at: IpUtils::PRIVATE_RANGES);

        // Schutz-Kopfzeilen und X-Request-Id für alle Antworten kommen aus eduksx/core.
        $middleware->web(append: [
            SessionTimeout::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
        $middleware->alias(['two-factor' => EnsureTwoFactorConfirmed::class]);
        $middleware->redirectGuestsTo('/anmelden');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'password', 'password_confirmation']);
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
        // API: Fehler als application/problem+json (API-Standard A6)
        Problem::register($exceptions);
        $exceptions->report(DatabaseErrors::report(...));   // nie die Werte aus der Abfrage
        $exceptions->respond(NotFoundPage::respond(...));
    })->create();
