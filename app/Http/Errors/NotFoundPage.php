<?php

namespace App\Http\Errors;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Inertia\ExceptionResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Freundliche Seite «Seite nicht gefunden» statt der nackten 404-Seite; der Statuscode bleibt 404. Nur mit Sitzung und
 * nur für GET/HEAD: Ein Formular auf einen gelöschten Datensatz soll nicht auf die Fehlerseite wechseln. API und JSON
 * behalten application/problem+json. Die Seite nennt die aufgerufene Adresse nicht (kann Token enthalten).
 */
final class NotFoundPage
{
    public static function respond(Response $response, Throwable $e, Request $request): Response
    {
        if ($response->getStatusCode() !== 404
            || ! $request->isMethod('GET') && ! $request->isMethod('HEAD')
            || ! $request->hasSession()
            || $request->is('api', 'api/*')
            || $request->expectsJson()) {
            return $response;
        }

        try {
            return (new ExceptionResponse($e, $request, $response, app(Router::class), app(Kernel::class)))
                ->render('fehler', ['status' => 404])
                ->usingMiddleware(HandleInertiaRequests::class)
                ->withSharedData()
                ->toResponse($request);
        } catch (Throwable) {
            // Fehler beim Aufbau der Seite: lieber die schlichte 404-Seite als ein 500
            return $response;
        }
    }
}
