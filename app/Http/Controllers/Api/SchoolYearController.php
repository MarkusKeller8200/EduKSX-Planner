<?php

namespace App\Http\Controllers\Api;

use App\Calendar\CalendarPresenter;
use App\Calendar\CalendarReader;
use App\Calendar\SchoolYearInput;
use App\Http\Controllers\Controller;
use App\Models\CalendarArea;
use App\Models\CalendarRole;
use App\Models\CalendarSource;
use App\Models\SchoolYear;
use App\Planner\Dates;
use App\Planner\HolidayPeriod;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Schuljahre, Ferien, Arbeits- und Schultage für andere Module (PLN-F-10). */
class SchoolYearController extends Controller
{
    use ReadsPeriod;

    public function __construct(private readonly CalendarReader $reader) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(CursorPagination::paginate(SchoolYear::query(), $request, ['starts_on', 'name'], 'id', function (SchoolYear $year): array {
            $data = ['id' => $year->id, 'platform_id' => $year->platform_id, 'name' => $year->name];
            foreach (SchoolYearInput::DATES as $field) {
                $data[$field] = $year->getAttribute($field)?->toDateString();
            }

            return $data;
        }), headers: ETag::privateHeaders());
    }

    /** Ferien, freie Tage und berechnete Feiertage, die den Zeitraum berühren. */
    public function holidays(Request $request): JsonResponse
    {
        [$from, $until] = $this->requirePeriod($request, 800);
        $data = [];
        $entered = [];
        foreach ($this->reader->calendar()->years as $year) {
            foreach ($year->holidays as $holiday) {
                /** @var HolidayPeriod $holiday */
                if ($holiday->from <= $until && $holiday->until >= $from) {
                    $data[] = ['name' => $holiday->name, 'holiday_type' => $holiday->type->value, 'anchor' => $holiday->anchor, 'valid_from' => $holiday->from, 'valid_until' => $holiday->until, 'has_lessons' => ! $holiday->type->isFree(), 'calculated' => false];
                    $entered[$holiday->from.$holiday->name] = true;
                }
            }
        }
        foreach (CalendarPresenter::publicHolidays($from, $until) as $day => $name) {
            if (! isset($entered[$day.$name])) {
                $data[] = ['name' => $name, 'holiday_type' => 'public_holiday', 'anchor' => null, 'valid_from' => $day, 'valid_until' => $day, 'has_lessons' => false, 'calculated' => true];
            }
        }
        usort($data, fn (array $a, array $b): int => [$a['valid_from'], $a['name']] <=> [$b['valid_from'], $b['name']]);

        return response()->json(['data' => $data, 'meta' => ['from' => $from, 'until' => $until, 'count' => count($data)]], headers: ETag::privateHeaders());
    }

    public function days(Request $request): JsonResponse
    {
        [$from, $until] = $this->requirePeriod($request, 400);
        $calendar = $this->reader->calendar();
        $data = [];
        for ($day = Dates::number($from); $day <= Dates::number($until); $day++) {
            $data[] = ['date' => Dates::fromNumber($day), 'is_workday' => $calendar->isWorkday($day), 'is_school_day' => $calendar->isSchoolDay($day), 'in_school_year' => $calendar->covers($day), 'reason' => $calendar->reason($day)];
        }

        return response()->json([
            'data' => $data,
            'meta' => ['from' => $from, 'until' => $until, 'workdays' => count(array_filter($data, fn (array $d): bool => $d['is_workday'])), 'school_days' => count(array_filter($data, fn (array $d): bool => $d['is_school_day']))],
        ], headers: ETag::privateHeaders());
    }

    /** Bereiche, Rollen und Quellen, damit andere Module Termine anlegen können. */
    public function catalogs(): JsonResponse
    {
        $list = fn (string $model): array => $model::query()->orderBy('position')->orderBy('code')->get()
            ->map(fn (CalendarArea|CalendarRole|CalendarSource $row): array => ['id' => $row->id, 'code' => $row->code, 'name' => $row->name, 'color' => $row->color, 'is_active' => $row->is_active])->all();

        return response()->json(['data' => ['areas' => $list(CalendarArea::class), 'roles' => $list(CalendarRole::class), 'sources' => $list(CalendarSource::class)]], headers: ETag::privateHeaders());
    }
}
