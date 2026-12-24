<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarArea;
use App\Models\CalendarEvent;
use App\Models\CalendarEventRole;
use App\Models\CalendarRole;
use App\Models\CalendarSource;
use App\Models\CalendarSubscription;
use App\Models\CalendarTerm;
use App\Support\Organization;
use EduKSX\Core\Eloquent\StaleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Kataloge (PLN-F-13). Zeitpunkte und Intervalle kommen aus dem Programm: änderbar sind Text, Farbe und «Aktiv». */
class CatalogController extends Controller
{
    public const COLORS = ['brand', 'slate', 'sky', 'cyan', 'teal', 'emerald', 'amber', 'orange', 'rose', 'violet', 'indigo'];

    public const CATALOGS = [
        'bereiche' => ['name' => 'Bereiche', 'one' => 'Bereich', 'model' => CalendarArea::class, 'type' => null],
        'rollen' => ['name' => 'Rollen', 'one' => 'Rolle', 'model' => CalendarRole::class, 'type' => null],
        'quellen' => ['name' => 'Quellen', 'one' => 'Quelle', 'model' => CalendarSource::class, 'type' => null],
        'zeitpunkte' => ['name' => 'Zeitpunkte', 'one' => 'Zeitpunkt', 'model' => CalendarTerm::class, 'type' => 'anchor'],
        'intervalle' => ['name' => 'Intervalle', 'one' => 'Intervall', 'model' => CalendarTerm::class, 'type' => 'interval'],
        'perioden' => ['name' => 'Perioden', 'one' => 'Periode', 'model' => CalendarTerm::class, 'type' => 'period'],
    ];

    public function index(string $catalog = 'bereiche'): Response
    {
        $definition = $this->definition($catalog);
        $usage = match ($catalog) {
            'bereiche' => CalendarEvent::withTrashed()->toBase()->selectRaw('calendar_area_id as id, count(*) as n')->groupBy('calendar_area_id')->pluck('n', 'id'),
            'quellen' => CalendarEvent::withTrashed()->toBase()->whereNotNull('calendar_source_id')->selectRaw('calendar_source_id as id, count(*) as n')->groupBy('calendar_source_id')->pluck('n', 'id'),
            'rollen' => CalendarEventRole::query()->toBase()->selectRaw('calendar_role_id as id, count(*) as n')->groupBy('calendar_role_id')->pluck('n', 'id'),
            'perioden' => CalendarTerm::query()->toBase()->whereNotNull('period_id')->selectRaw('period_id as id, count(*) as n')->groupBy('period_id')->pluck('n', 'id'),
            default => collect(),
        };

        return Inertia::render('admin/catalogs', [
            'catalog' => $catalog,
            'catalogs' => array_map(fn (array $c): string => $c['name'], self::CATALOGS),
            'one' => $definition['one'],
            // Zeitpunkte und Intervalle sind fest mit der Berechnung verbunden
            'fixed' => in_array($definition['type'], ['anchor', 'interval'], true),
            'rows' => $this->query($definition)->orderBy('position')->orderBy('name')->get()->map(fn ($row): array => [
                'id' => $row->id, 'code' => $row->code, 'name' => $row->name, 'description' => $row->description, 'color' => $row->color, 'position' => $row->position,
                'is_active' => $row->is_active, 'lock_version' => $row->lock_version, 'used' => (int) ($usage[$row->id] ?? 0),
                'period_id' => $row->getAttribute('period_id'), 'times_per_year' => $row->getAttribute('times_per_year') === null ? null : (float) $row->getAttribute('times_per_year'),
            ])->all(),
            'periods' => $catalog === 'intervalle' ? CalendarTerm::query()->where('term_type', 'period')->orderBy('position')->get()->map(fn (CalendarTerm $t): array => ['id' => $t->id, 'name' => $t->name])->all() : [],
            'colors' => self::COLORS,
        ]);
    }

    public function store(Request $request, string $catalog): RedirectResponse
    {
        $definition = $this->definition($catalog);
        abort_if(in_array($definition['type'], ['anchor', 'interval'], true), 404);
        $data = $this->validated($request, $catalog, null);
        $definition['model']::query()->create($data + ($definition['type'] !== null ? ['term_type' => $definition['type']] : []));

        return redirect()->route('admin.catalogs.index', $catalog)->with('status', "{$definition['one']} «{$data['name']}» angelegt.");
    }

    public function update(Request $request, string $catalog, string $id): RedirectResponse
    {
        $definition = $this->definition($catalog);
        $row = $this->query($definition)->findOrFail($id);
        $data = $this->validated($request, $catalog, $id);
        try {
            $row->assertLockVersion($request->integer('lock_version'));
            $row->fill($data)->save();
        } catch (StaleModel) {
            throw ValidationException::withMessages(['name' => 'Jemand hat diesen Eintrag inzwischen geändert. Bitte die Seite neu laden.']);
        }

        return redirect()->route('admin.catalogs.index', $catalog)->with('status', "{$definition['one']} «{$row->name}» gespeichert.");
    }

    /** Löschen nur, was nirgends verwendet wird; sonst bleibt «nicht mehr aktiv». */
    public function destroy(string $catalog, string $id): RedirectResponse
    {
        $definition = $this->definition($catalog);
        abort_if(in_array($definition['type'], ['anchor', 'interval'], true), 404);
        $row = $this->query($definition)->findOrFail($id);
        $used = match ($catalog) {
            'bereiche' => CalendarEvent::withTrashed()->where('calendar_area_id', $id)->exists(),
            'quellen' => CalendarEvent::withTrashed()->where('calendar_source_id', $id)->exists(),
            'rollen' => CalendarEventRole::query()->where('calendar_role_id', $id)->exists() || CalendarSubscription::query()->where('calendar_role_id', $id)->exists(),
            default => CalendarTerm::query()->where('period_id', $id)->exists(),
        };
        if ($used) {
            throw ValidationException::withMessages(['delete' => "«{$row->name}» wird noch verwendet. Entfernen Sie stattdessen das Häkchen bei «Aktiv»."]);
        }
        $row->delete();

        return redirect()->route('admin.catalogs.index', $catalog)->with('status', "{$definition['one']} «{$row->name}» gelöscht.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $catalog, ?string $id): array
    {
        $definition = $this->definition($catalog);
        $table = (new $definition['model'])->getTable();
        $request->merge(['code' => trim((string) $request->input('code'))]);

        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique($table, 'code')->where('organization_id', Organization::id())->where(fn ($q) => $definition['type'] !== null ? $q->where('term_type', $definition['type']) : $q)->ignore($id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['required', Rule::in(self::COLORS)],
            'position' => ['required', 'integer', 'between:0,9999'],
            'is_active' => ['required', 'boolean'],
        ] + ($definition['type'] === 'period' ? ['times_per_year' => ['required', 'numeric', 'gt:0', 'max:366']] : [])
          + ($definition['type'] === 'interval' ? ['period_id' => ['nullable', 'uuid', Rule::exists('calendar_terms', 'id')->where('organization_id', Organization::id())->where('term_type', 'period')]] : []),
            ['code.unique' => 'Dieses Kürzel gibt es schon.'],
            ['code' => 'Kürzel', 'name' => 'Bezeichnung', 'description' => 'Beschreibung', 'color' => 'Farbe', 'position' => 'Reihenfolge', 'times_per_year' => 'Anzahl pro Jahr', 'period_id' => 'Periode']);
    }

    /** @return array{name: string, one: string, model: class-string<CalendarArea|CalendarRole|CalendarSource|CalendarTerm>, type: string|null} */
    private function definition(string $catalog): array
    {
        return self::CATALOGS[Str::lower($catalog)] ?? abort(404);
    }

    /**
     * @param  array{name: string, one: string, model: class-string<CalendarArea|CalendarRole|CalendarSource|CalendarTerm>, type: string|null}  $definition
     * @return Builder<covariant CalendarArea|CalendarRole|CalendarSource|CalendarTerm>
     */
    private function query(array $definition): Builder
    {
        return $definition['model']::query()->when($definition['type'], fn ($q, $type) => $q->where('term_type', $type));
    }
}
