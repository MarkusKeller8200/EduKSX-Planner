<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Jede Seite steht in der Sitemap (EduKSX-Architektur, KONZEPT-MODULVORLAGE S7). */
class SitemapTest extends TestCase
{
    /** Keine eigenen Seiten: Umleitungen, Dateien, Zwischenschritte und Formulare, die ihre Liste öffnet. */
    private const NOT_LISTED = [
        'admin', 'anmelden/code', 'anmelden/einrichten', 'konto/codes', 'termine/neu', 'schuljahre/neu',
        'kalender/export', 'openapi/planner-v1.json', 'version.json', 'robots.txt', 'sitemap.xml', 'up', 'health', 'metrics',
    ];

    public function test_every_page_is_listed(): void
    {
        $source = File::get(resource_path('js/lib/nav.tsx')).File::get(resource_path('js/pages/info/sitemap.tsx'));
        $missing = [];
        foreach (Route::getRoutes()->getRoutesByMethod()['GET'] as $route) {
            $uri = (string) preg_replace('#/?\{[^}]+\?\}#', '', $route->uri());
            if (str_contains($uri, '{') || in_array($uri, self::NOT_LISTED, true) || preg_match('#^(api/v1/|\.well-known/|_)#', $uri) === 1) {
                continue;
            }
            $href = '/'.ltrim($uri, '/');
            if (! str_contains($source, "'{$href}'")) {
                $missing[] = $href;
            }
        }

        $this->assertSame([], $missing);
    }
}
