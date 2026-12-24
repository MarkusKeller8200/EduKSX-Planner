<?php

namespace App\Http\Controllers;

use App\Support\AppVersion;
use App\Support\PlannerSettings;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

/** Öffentliche Seiten der Fusszeile: Hilfe, Recht, Versionen, Schnittstelle und Sitemap. */
class InfoController extends Controller
{
    public function page(Request $request): Response
    {
        return Inertia::render('info/'.$request->route()?->defaults['page'], ['repository' => rtrim((string) config('planner.footer.repository'), '/')]);
    }

    public function imprint(Settings $settings): Response
    {
        return Inertia::render('info/impressum', ['operator' => array_map(fn (string $key): string => trim((string) $settings->get($key)), PlannerSettings::OPERATOR)]);
    }

    public function versions(): Response
    {
        return Inertia::render('info/versionen', ['releases' => self::releases((string) File::get(base_path('CHANGELOG.md')))]);
    }

    public function licenses(): Response
    {
        /** @var array{groups: array<string, string>, items: list<array<string, string>>} $data */
        $data = json_decode((string) File::get(base_path('docs/third-party.json')), true, flags: JSON_THROW_ON_ERROR);

        return Inertia::render('info/lizenzen', [
            'groups' => $data['groups'],
            'items' => array_map(fn (array $i): array => ['name' => $i['name'], 'group' => $i['group'], 'use' => $i['use'] ?? '', 'license' => $i['license'] ?? '', 'url' => $i['url'] ?? null], $data['items']),
        ]);
    }

    public function api(): Response
    {
        return Inertia::render('info/api', ['spec' => self::specification()]);
    }

    public function version(): JsonResponse
    {
        return response()->json(AppVersion::current(), 200, ['Cache-Control' => 'no-store']);
    }

    public function openapi(): HttpResponse
    {
        return response((string) File::get(base_path('openapi/planner-v1.json')), 200, ['Content-Type' => 'application/json', 'Cache-Control' => 'public, max-age=300']);
    }

    public function sitemap(): Response
    {
        return Inertia::render('info/sitemap');
    }

    /** @return list<array{version: string, date: string|null, sections: list<array{title: string, entries: list<string>}>}> */
    public static function releases(string $markdown): array
    {
        $releases = [];
        foreach (preg_split('/^## /m', $markdown) ?: [] as $i => $block) {
            if ($i === 0 || preg_match('/^\[?([^\]\n]+?)\]?(?:\s+[–-]\s+(\S+))?\s*$/mu', strtok($block, "\n") ?: '', $m) !== 1) {
                continue;
            }
            $sections = [];
            foreach (preg_split('/^### /m', $block) ?: [] as $j => $part) {
                [$title, $body] = [$j === 0 ? '' : trim(strtok($part, "\n") ?: ''), (string) strstr($part, "\n")];
                // Einträge mit Folgezeilen zusammenziehen; Auszeichnung entfernen, weil die Seite reinen Text zeigt
                preg_match_all('/^- (.*(?:\n {2,}\S.*)*)/m', $body, $entries);
                $entries = array_map(fn (string $e): string => (string) preg_replace(['/\s*\n\s+/', '/\[([^\]]+)\]\([^)]+\)/', '/\*\*|`/'], [' ', '$1', ''], $e), $entries[1]);
                if ($entries !== []) {
                    $sections[] = ['title' => $title, 'entries' => $entries];
                }
            }
            $releases[] = ['version' => $m[1], 'date' => $m[2] ?? null, 'sections' => $sections];
        }

        return $releases;
    }

    /** @return array<string, mixed> Angaben für die Seite «Schnittstelle» */
    private static function specification(): array
    {
        /** @var array<string, mixed> $spec */
        $spec = json_decode((string) File::get(base_path('openapi/planner-v1.json')), true, flags: JSON_THROW_ON_ERROR);
        $resolve = function (array $node) use ($spec): array {
            if (! isset($node['$ref'])) {
                return $node;
            }

            return (array) data_get($spec, str_replace('/', '.', substr((string) $node['$ref'], 2)), []);
        };
        $endpoints = [];
        foreach ($spec['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                if (! is_array($operation) || ! isset($operation['operationId'])) {
                    continue;
                }
                $parameters = array_map(function (array $p) use ($resolve): array {
                    $p = $resolve($p);

                    return ['name' => $p['name'], 'in' => $p['in'], 'type' => self::type($resolve($p['schema'] ?? [])), 'required' => (bool) ($p['required'] ?? false), 'description' => $p['description'] ?? ''];
                }, [...($operations['parameters'] ?? []), ...($operation['parameters'] ?? [])]);
                $responses = [];
                foreach ($operation['responses'] as $status => $response) {
                    $responses[] = ['status' => (string) $status, 'description' => $resolve($response)['description'] ?? ''];
                }
                $endpoints[] = [
                    'id' => $operation['operationId'], 'method' => strtoupper((string) $method), 'path' => $path, 'summary' => $operation['summary'] ?? '', 'description' => $operation['description'] ?? '',
                    'tag' => $operation['tags'][0] ?? '', 'scope' => (string) ($operation['x-eduksx-ability'] ?? ''), 'parameters' => $parameters, 'responses' => $responses,
                ];
            }
        }

        return ['version' => $spec['info']['version'], 'description' => $spec['info']['description'], 'endpoints' => $endpoints];
    }

    /** @param  array<string, mixed>  $schema */
    private static function type(array $schema): string
    {
        $type = $schema['type'] ?? 'string';

        return (is_array($type) ? implode(' | ', $type) : (string) $type).(isset($schema['format']) ? " ({$schema['format']})" : '');
    }
}
