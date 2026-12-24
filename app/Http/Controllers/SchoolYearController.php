<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarReader;
use App\Calendar\SchoolYearCheck;
use App\Calendar\SchoolYearInput;
use App\Calendar\SchoolYearWriter;
use App\Models\SchoolHoliday;
use App\Models\SchoolYear;
use App\Planner\Dates;
use App\Planner\HolidayType;
use App\Planner\TimeRule;
use EduKSX\Core\Eloquent\StaleModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SchoolYearController extends Controller
{
    public function __construct(private readonly SchoolYearWriter $writer) {}

    public function index(): Response
    {
        return Inertia::render('school-years/index', [
            'today' => CalendarReader::today(),
            'years' => SchoolYear::query()->with('holidays')->orderByDesc('starts_on')->get()->map(function (SchoolYear $year): array {
                $check = SchoolYearCheck::of($year->dates());

                return [
                    'id' => $year->id, 'name' => $year->name, 'starts_on' => $year->starts_on->toDateString(), 'ends_on' => $year->ends_on->toDateString(),
                    'school_days' => $check->schoolDays, 'hints' => count($check->hints), 'holidays' => $year->holidays->count(),
                ];
            })->all(),
        ]);
    }

    public function show(SchoolYear $schoolYear): Response
    {
        $schoolYear->load('holidays');
        $check = SchoolYearCheck::of($schoolYear->dates());

        return Inertia::render('school-years/show', [
            'year' => self::data($schoolYear) + ['id' => $schoolYear->id],
            'check' => ['school_days' => $check->schoolDays, 'first_semester' => $check->firstSemesterDays, 'second_semester' => $check->secondSemesterDays, 'hints' => $check->hints],
            'types' => self::types(),
            'anchors' => TimeRule::HOLIDAY_ANCHORS,
        ]);
    }

    /** Neues Schuljahr: Vorschlag aus dem letzten, um 52 Wochen verschoben (gleiche Wochentage). */
    public function create(): Response
    {
        $last = SchoolYear::query()->with('holidays')->orderByDesc('starts_on')->first();
        $data = $last !== null ? self::data($last) : null;
        if ($data !== null) {
            $shift = fn (?string $date): ?string => $date === null ? null : Dates::addDays($date, 364);
            foreach (SchoolYearInput::DATES as $field) {
                $data[$field] = $shift($data[$field]);
            }
            $data['changeover_on'] = $last->changeover_on?->addYear()->toDateString();
            $first = Dates::year((string) $data['starts_on']);
            $data['name'] = $first.'/'.substr((string) ($first + 1), 2);
            // einzelne freie Tage hängen meist an Ostern und werden neu erfasst
            $data['holidays'] = array_values(array_map(
                fn (array $h): array => ['id' => null, 'valid_from' => $shift($h['valid_from']), 'valid_until' => $shift($h['valid_until'])] + $h,
                array_filter($data['holidays'], fn (array $h): bool => $h['holiday_type'] === HolidayType::Holidays->value),
            ));
        } else {
            $year = Dates::year(CalendarReader::today()) - (Dates::month(CalendarReader::today()) < 6 ? 1 : 0);
            $data = ['name' => $year.'/'.substr((string) ($year + 1), 2)] + array_fill_keys(SchoolYearInput::DATES, null) + ['holidays' => []];
            $data['changeover_on'] = "{$year}-08-01";
            foreach (TimeRule::HOLIDAY_ANCHORS as $anchor => $name) {
                $data['holidays'][] = ['id' => null, 'name' => $name, 'holiday_type' => HolidayType::Holidays->value, 'anchor' => $anchor, 'valid_from' => null, 'valid_until' => null];
            }
        }

        return $this->form(null, $data, $last?->name);
    }

    public function edit(SchoolYear $schoolYear): Response
    {
        $schoolYear->load('holidays');

        return $this->form($schoolYear, self::data($schoolYear), null);
    }

    public function store(Request $request): RedirectResponse
    {
        $year = $this->writer->save(new SchoolYear, SchoolYearInput::validate($request->all()));

        return redirect()->route('school-years.show', $year)->with('status', 'Schuljahr angelegt.');
    }

    public function update(Request $request, SchoolYear $schoolYear): RedirectResponse
    {
        $data = SchoolYearInput::validate($request->all(), $schoolYear);
        try {
            $schoolYear->assertLockVersion($request->integer('lock_version'));
            $this->writer->save($schoolYear, $data);
        } catch (StaleModel) {
            throw ValidationException::withMessages(['lock_version' => 'Jemand hat dieses Schuljahr inzwischen geändert. Bitte die Seite neu laden und die Änderung nochmals eingeben.']);
        }

        return redirect()->route('school-years.show', $schoolYear)->with('status', 'Änderungen gespeichert.');
    }

    public function destroy(SchoolYear $schoolYear): RedirectResponse
    {
        $this->writer->delete($schoolYear);

        return redirect()->route('school-years.index')->with('status', "Schuljahr {$schoolYear->name} gelöscht.");
    }

    /** @param  array<string, mixed>  $data */
    private function form(?SchoolYear $year, array $data, ?string $copiedFrom): Response
    {
        return Inertia::render('school-years/form', [
            'year' => $year === null ? null : ['id' => $year->id, 'name' => $year->name, 'lock_version' => $year->lock_version],
            'data' => $data,
            'copied_from' => $copiedFrom,
            'types' => self::types(),
            'anchors' => TimeRule::HOLIDAY_ANCHORS,
        ]);
    }

    /** @return array<string, mixed> */
    private static function data(SchoolYear $year): array
    {
        $data = ['name' => $year->name];
        foreach (SchoolYearInput::DATES as $field) {
            $data[$field] = $year->getAttribute($field)?->toDateString();
        }
        $data['holidays'] = $year->holidays->map(fn (SchoolHoliday $h): array => [
            'id' => $h->id, 'name' => $h->name, 'holiday_type' => $h->holiday_type->value, 'anchor' => $h->anchor,
            'valid_from' => $h->valid_from->toDateString(), 'valid_until' => $h->valid_until->toDateString(),
        ])->all();

        return $data;
    }

    /** @return array<string, string> */
    private static function types(): array
    {
        $types = [];
        foreach (HolidayType::cases() as $type) {
            $types[$type->value] = $type->label();
        }

        return $types;
    }
}
