<?php

namespace App\Calendar;

use App\Models\CalendarEvent;
use App\Models\CalendarEventParticipant;
use App\Models\CalendarEventRole;
use App\Models\CalendarEventTask;
use App\Planner\HolidayRule;
use App\Planner\TimeRule;
use App\Support\Organization;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator as ValidatorInstance;
use InvalidArgumentException;

/** Prüft die Angaben eines Termins; dieselben Regeln für Formular und Schnittstelle. */
final class EventInput
{
    public const PARTICIPATION = ['A' => 'executes', 'E' => 'decides', 'V' => 'is_responsible', 'M' => 'contributes'];

    public const FIELDS = ['event_type', 'title', 'calendar_area_id', 'calendar_source_id', 'time_rule', 'only_year', 'every_years', 'cycle_start_year', 'holiday_rule', 'starts_at', 'ends_at', 'location', 'flow_template_code', 'note'];

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<string, mixed> geprüfte Angaben, `time_rule` in kanonischer Form
     */
    public static function validate(array $data): array
    {
        $validator = Validator::make($data, [
            'event_type' => ['required', Rule::enum(EventType::class)],
            'title' => ['required', 'string', 'max:200'],
            'calendar_area_id' => ['required', 'uuid', self::exists('calendar_areas')],
            'calendar_source_id' => ['nullable', 'uuid', self::exists('calendar_sources')],
            'time_rule' => ['required', 'array:type,date,from,until,week,quarter,anchor,offset,unit,section,at,day,weekday'],
            'only_year' => ['nullable', 'integer', 'between:2000,2100', 'prohibits:every_years'],
            'every_years' => ['nullable', 'integer', 'between:2,20', 'required_with:cycle_start_year'],
            'cycle_start_year' => ['nullable', 'integer', 'between:2000,2100', 'required_with:every_years'],
            'holiday_rule' => ['nullable', Rule::enum(HolidayRule::class)],
            'starts_at' => ['nullable', 'date_format:H:i', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:120'],
            'flow_template_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'note' => ['nullable', 'string', 'max:4000'],
            'roles' => ['sometimes', 'array', 'max:30'],
            'roles.*.calendar_role_id' => ['required', 'uuid', 'distinct', self::exists('calendar_roles')],
            'roles.*.participation' => ['required', 'array', 'min:1'],
            'roles.*.participation.*' => ['required', 'string', Rule::in(array_keys(self::PARTICIPATION))],
            'tasks' => ['sometimes', 'array', 'max:50'],
            'tasks.*.id' => ['nullable', 'uuid', 'distinct'],
            'tasks.*.title' => ['required', 'string', 'max:200'],
            'participants' => ['sometimes', 'array', 'max:60'],
            'participants.*.participant_type' => ['required', Rule::enum(ParticipantType::class)],
            'participants.*.platform_id' => ['nullable', 'uuid'],
            'participants.*.label' => ['required', 'string', 'max:80'],
        ], [
            'only_year.prohibits' => '«Nur im Jahr» und «alle n Jahre» schliessen sich aus.',
            'flow_template_code.regex' => 'Erlaubt sind Buchstaben, Ziffern, Punkt und Bindestrich.',
            'ends_at.after' => 'Das Ende liegt nach dem Beginn.',
        ], [
            'event_type' => 'Art', 'title' => 'Titel', 'calendar_area_id' => 'Bereich', 'calendar_source_id' => 'Quelle', 'time_rule' => 'Zeitregel',
            'only_year' => 'Nur im Jahr', 'every_years' => 'Alle n Jahre', 'cycle_start_year' => 'Ab Jahr', 'holiday_rule' => 'Ferienregel',
            'starts_at' => 'Beginn', 'ends_at' => 'Ende', 'location' => 'Ort', 'flow_template_code' => 'Ablaufvorlage', 'note' => 'Notiz',
            'roles.*.calendar_role_id' => 'Rolle', 'roles.*.participation' => 'Beteiligung', 'tasks.*.title' => 'Teilaufgabe',
            'participants.*.participant_type' => 'Art', 'participants.*.label' => 'Teilnehmende',
        ]);

        $rule = null;
        $validator->after(function (ValidatorInstance $v) use ($data, &$rule): void {
            if ($v->errors()->has('time_rule') || ! is_array($data['time_rule'] ?? null)) {
                return;
            }
            try {
                $rule = TimeRule::from($data['time_rule']);
            } catch (InvalidArgumentException $e) {
                $v->errors()->add('time_rule', $e->getMessage());

                return;
            }
            if (! $rule->isYearly() && (($data['only_year'] ?? null) !== null || ($data['every_years'] ?? null) !== null)) {
                $v->errors()->add('time_rule', '«Nur im Jahr» und «alle n Jahre» gelten nur für Termine einmal im Jahr.');
            }
            if (in_array($rule->type, TimeRule::DAILY, true) && in_array($data['holiday_rule'] ?? null, ['before', 'after'], true)) {
                $v->errors()->add('holiday_rule', 'Tägliche Termine lassen sich nicht verschieben, nur auslassen.');
            }
            $seen = [];
            foreach ((array) ($data['participants'] ?? []) as $i => $participant) {
                $key = is_array($participant) ? json_encode([$participant['participant_type'] ?? null, $participant['label'] ?? null]) : null;
                if ($key !== null && isset($seen[$key])) {
                    $v->errors()->add("participants.{$i}.label", 'Dieser Eintrag ist doppelt.');
                }
                $seen[(string) $key] = true;
            }
        });
        /** @var array<string, mixed> $valid */
        $valid = $validator->validate();
        if ($rule instanceof TimeRule) {
            $valid['time_rule'] = $rule->toArray();
        }

        return $valid;
    }

    /** @return array<string, mixed> heutiger Stand in der Form von validate(), Grundlage für PATCH und Formular */
    public static function fromEvent(CalendarEvent $event): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            $value = $event->getAttribute($field);
            $data[$field] = $value instanceof \BackedEnum ? $value->value : $value;
        }
        $data['roles'] = $event->participations->map(fn (CalendarEventRole $r): array => ['calendar_role_id' => $r->calendar_role_id, 'participation' => $r->letters()])->values()->all();
        $data['tasks'] = $event->tasks->map(fn (CalendarEventTask $t): array => ['id' => $t->id, 'title' => $t->title])->values()->all();
        $data['participants'] = $event->participants->map(fn (CalendarEventParticipant $p): array => ['participant_type' => $p->participant_type->value, 'platform_id' => $p->platform_id, 'label' => $p->label])->values()->all();

        return $data;
    }

    private static function exists(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('organization_id', Organization::id());
    }
}
