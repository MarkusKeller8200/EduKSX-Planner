<?php

namespace App\Calendar;

use App\Models\SchoolYear;
use App\Planner\HolidayType;
use App\Planner\TimeRule;
use App\Support\Organization;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

/** Prüft ein Schuljahr mit seinen Ferien und freien Tagen (PLN-F-04): was hier scheitert, wird nicht gespeichert. */
final class SchoolYearInput
{
    public const DATES = ['starts_on', 'ends_on', 'changeover_on', 'first_semester_ends_on', 'second_semester_starts_on', 'second_trimester_starts_on', 'third_trimester_starts_on'];

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<string, mixed>
     */
    public static function validate(array $data, ?SchoolYear $year = null): array
    {
        $date = ['nullable', 'date_format:Y-m-d', 'after:1999-12-31', 'before:2101-01-01'];
        $labels = [
            'name' => 'Bezeichnung', 'starts_on' => 'Schuljahresbeginn', 'ends_on' => 'Schuljahresende', 'changeover_on' => 'Schuljahreswechsel',
            'first_semester_ends_on' => 'Ende 1. Semester', 'second_semester_starts_on' => 'Beginn 2. Semester',
            'second_trimester_starts_on' => 'Beginn 2. Trimester', 'third_trimester_starts_on' => 'Beginn 3. Trimester',
            'holidays.*.name' => 'Bezeichnung', 'holidays.*.holiday_type' => 'Art', 'holidays.*.anchor' => 'Ferien', 'holidays.*.valid_from' => 'Erster Tag', 'holidays.*.valid_until' => 'Letzter Tag',
        ];
        $rules = ['name' => ['required', 'string', 'max:20', Rule::unique('school_years', 'name')->where('organization_id', Organization::id())->ignore($year?->id)]];
        foreach (self::DATES as $field) {
            $rules[$field] = in_array($field, ['starts_on', 'ends_on'], true) ? ['required', ...array_slice($date, 1)] : $date;
        }
        $rules += [
            'holidays' => ['present', 'array', 'max:80'],
            'holidays.*.id' => ['nullable', 'uuid', 'distinct'],
            'holidays.*.name' => ['required', 'string', 'max:120'],
            'holidays.*.holiday_type' => ['required', Rule::enum(HolidayType::class)],
            'holidays.*.anchor' => ['nullable', 'distinct', Rule::in(array_keys(TimeRule::HOLIDAY_ANCHORS))],
            'holidays.*.valid_from' => ['required', ...array_slice($date, 1)],
            'holidays.*.valid_until' => ['required', ...array_slice($date, 1), 'after_or_equal:holidays.*.valid_from'],
        ];
        $validator = Validator::make($data, $rules, ['holidays.*.anchor.distinct' => 'Diese Ferien sind schon erfasst.', 'holidays.*.valid_until.after_or_equal' => 'Der letzte Tag liegt vor dem ersten.'], $labels);
        $validator->after(function (ValidatorInstance $v) use ($data, $year, $labels): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $value = fn (string $key): string => (string) ($data[$key] ?? '');
            $order = function (array $fields) use ($v, $value, $labels): void {
                $previous = null;
                foreach ($fields as $field) {
                    if ($value($field) === '') {
                        continue;
                    }
                    if ($previous !== null && $value($field) <= $value($previous)) {
                        $v->errors()->add($field, "«{$labels[$field]}» muss nach «{$labels[$previous]}» liegen.");
                    }
                    $previous = $field;
                }
            };
            $order(['starts_on', 'first_semester_ends_on', 'second_semester_starts_on', 'ends_on']);
            $order(['starts_on', 'second_trimester_starts_on', 'third_trimester_starts_on', 'ends_on']);
            if ($value('changeover_on') > $value('starts_on')) {
                $v->errors()->add('changeover_on', 'Der Schuljahreswechsel liegt vor dem ersten Schultag oder am selben Tag.');
            }
            if ((strtotime($value('ends_on')) - strtotime($value('starts_on'))) / 86400 > 366) {
                $v->errors()->add('ends_on', 'Ein Schuljahr dauert höchstens ein Jahr.');
            }
            $overlap = SchoolYear::query()->whereKeyNot($year?->id)->where('starts_on', '<=', $value('ends_on'))->where('ends_on', '>=', $value('starts_on'))->value('name');
            if ($overlap !== null) {
                $v->errors()->add('starts_on', "Das Schuljahr überschneidet sich mit {$overlap}.");
            }
            foreach ((array) $data['holidays'] as $i => $holiday) {
                if (($holiday['anchor'] ?? null) !== null && $holiday['holiday_type'] !== HolidayType::Holidays->value) {
                    $v->errors()->add("holidays.{$i}.anchor", 'Nur Ferien steuern Zeitregeln.');
                }
                // Sommerferien schliessen an das Schuljahr an
                if ($holiday['valid_from'] < date('Y-m-d', (int) strtotime($value('starts_on').' -70 days')) || $holiday['valid_until'] > date('Y-m-d', (int) strtotime($value('ends_on').' +70 days'))) {
                    $v->errors()->add("holidays.{$i}.valid_from", 'Der Eintrag liegt ausserhalb dieses Schuljahrs.');
                }
            }
        });

        /** @var array<string, mixed> */
        return $validator->validate();
    }
}
