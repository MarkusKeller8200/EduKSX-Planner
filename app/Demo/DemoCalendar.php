<?php

namespace App\Demo;

use App\Calendar\CalendarReader;
use App\Calendar\CatalogDefaults;
use App\Calendar\DeadlineStatus;
use App\Calendar\EventInput;
use App\Calendar\EventWriter;
use App\Calendar\SchoolYearInput;
use App\Calendar\SchoolYearWriter;
use App\Models\CalendarArea;
use App\Models\CalendarEvent;
use App\Models\CalendarRole;
use App\Models\CalendarSource;
use App\Models\ExternalDeadline;
use App\Models\SchoolYear;
use App\Planner\Dates;
use App\Planner\PublicHolidays;
use App\Planner\TimeRule;

/** Erfundene Jahresplanung zum Ausprobieren: keine echten Schulen, Personen oder Ferienpläne. */
final readonly class DemoCalendar
{
    public function __construct(private EventWriter $events, private SchoolYearWriter $years) {}

    public function install(): void
    {
        CatalogDefaults::install();
        $today = CalendarReader::today();
        $first = Dates::year($today) - (Dates::month($today) < 8 ? 1 : 0);
        for ($year = $first - 1; $year <= $first + 2; $year++) {
            $this->schoolYear($year);
        }
        app()->forgetInstance(CalendarReader::class);
        foreach (self::events() as $event) {
            $this->event(...$event);
        }
        // Termine sind so alt wie das Schuljahr, damit auch Überfälliges zu sehen ist
        CalendarEvent::query()->toBase()->update(['created_at' => "{$first}-08-01 08:00:00"]);
        ExternalDeadline::query()->create(['source_module' => 'flow', 'source_reference' => 'demo-1', 'title' => 'Zugänge für neue Mitarbeitende bestellen', 'due_on' => Dates::addDays($today, 9), 'status' => DeadlineStatus::InProgress]);
        ExternalDeadline::query()->create(['source_module' => 'staffing', 'source_reference' => 'demo-2', 'title' => 'Rückmeldungen zu den Pensen prüfen', 'due_on' => Dates::addDays($today, 20), 'status' => DeadlineStatus::Open]);
    }

    private function schoolYear(int $year): void
    {
        $name = $year.'/'.substr((string) ($year + 1), 2);
        $monday = fn (int $isoYear, int $week): string => Dates::mondayOfWeek($isoYear, $week);
        $start = $monday($year, 34);
        $end = Dates::addDays($monday($year + 1, 28), 4);
        $holidays = [];
        $add = function (string $title, string $from, string $until, string $type = 'holidays', ?string $anchor = null) use (&$holidays): void {
            $holidays[] = ['name' => $title, 'holiday_type' => $type, 'anchor' => $anchor, 'valid_from' => $from, 'valid_until' => $until];
        };
        $add('Herbstferien', $monday($year, 41), Dates::addDays($monday($year, 42), 4), anchor: 'autumn_holidays');
        $christmas = $monday($year, 52);
        $add('Weihnachtsferien', $christmas, Dates::addDays($christmas, 11), anchor: 'christmas_holidays');
        $add('Sportferien', $monday($year + 1, 8), Dates::addDays($monday($year + 1, 9), 4), anchor: 'sports_holidays');
        $add('Frühlingsferien', $monday($year + 1, 17), Dates::addDays($monday($year + 1, 18), 4), anchor: 'spring_holidays');
        $add('Sommerferien', Dates::addDays($end, 3), Dates::addDays($monday($year + 1, 33), 4), anchor: 'summer_holidays');
        $add('Weiterbildungstag des Teams', Dates::addDays($monday($year, 46), 4), Dates::addDays($monday($year, 46), 4), 'training_day');
        $ascension = Dates::addDays(PublicHolidays::easter($year + 1), 40);
        $add('Brücke nach Auffahrt', $ascension, $ascension, 'bridge_day');
        $add('Schulschluss um 12 Uhr', $end, $end, 'special_day');
        $this->years->save(new SchoolYear, SchoolYearInput::validate([
            'name' => $name, 'starts_on' => $start, 'ends_on' => $end, 'changeover_on' => "{$year}-08-01",
            'first_semester_ends_on' => Dates::addDays($monday($year + 1, 5), 4), 'second_semester_starts_on' => $monday($year + 1, 6),
            'second_trimester_starts_on' => $monday($year, 47), 'third_trimester_starts_on' => $monday($year + 1, 11), 'holidays' => $holidays,
        ]));
    }

    /**
     * @param  array<string, int|string>  $rule
     * @param  array<string, mixed>  $more
     */
    private function event(string $type, string $title, string $area, array $rule, string $roles, array $more = []): void
    {
        $ids = fn (string $model): array => $model::query()->pluck('id', 'code')->all();
        $roleIds = $ids(CalendarRole::class);
        $source = $more['source'] ?? 'JP';
        unset($more['source']);
        $more['tasks'] = array_map(fn (string $t): array => ['title' => $t], $more['tasks'] ?? []);
        $this->events->create(EventInput::validate($more + [
            'event_type' => $type, 'title' => $title, 'calendar_area_id' => $ids(CalendarArea::class)[$area], 'calendar_source_id' => $ids(CalendarSource::class)[$source],
            'time_rule' => TimeRule::from($rule)->toArray(),
            'roles' => array_map(function (string $role) use ($roleIds): array {
                [$code, $letters] = explode(':', $role);

                return ['calendar_role_id' => $roleIds[$code], 'participation' => str_split($letters)];
            }, explode(' ', $roles)),
        ]));
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: array<string, int|string>, 4: string, 5?: array<string, mixed>}> */
    private static function events(): array
    {
        $anchor = fn (string $key, int $offset = 0, string $unit = 'days'): array => ['type' => 'anchor', 'anchor' => $key, 'offset' => $offset, 'unit' => $unit];
        $classes = fn (string ...$labels): array => array_map(fn (string $l): array => ['participant_type' => 'class', 'label' => $l], $labels);
        $year = Dates::year(CalendarReader::today());

        return [
            // Führung und Organisation
            ['convention', 'Gesamtkonvent', 'FUE', $anchor('school_year_start', -3), 'SL:AV SK:E LP:M', ['starts_at' => '08:30', 'ends_at' => '12:00', 'location' => 'Aula', 'participants' => [['participant_type' => 'team', 'label' => 'Schulteam']]]],
            ['meeting', 'Sitzung der Schulleitung', 'FUE', ['type' => 'weekly', 'weekday' => 2], 'SL:AV SV:M', ['starts_at' => '09:00', 'ends_at' => '10:30', 'location' => 'Sitzungszimmer', 'holiday_rule' => 'skip']],
            ['meeting', 'Schulkonferenz', 'FUE', ['type' => 'section', 'section' => 'quarter', 'at' => 'start', 'offset' => 35], 'SL:V SK:E LP:M', ['starts_at' => '16:15', 'ends_at' => '18:00', 'location' => 'Aula', 'holiday_rule' => 'after']],
            ['task', 'Jahresprogramm entwerfen', 'FUE', $anchor('school_year_end', -3, 'months'), 'SL:AV SK:E SPF:E', ['tasks' => ['Ziele des laufenden Jahres auswerten', 'Schwerpunkte mit dem Team sammeln', 'Entwurf der Schulpflege vorlegen']]],
            ['task', 'Leitbild überprüfen', 'FUE', ['type' => 'quarter', 'quarter' => 4], 'SL:V SK:E SPF:E', ['every_years' => 4, 'cycle_start_year' => $year + 1]],
            // Personal und Einsatzplanung (PLN-F-14)
            ['deadline', 'Stellenplan einreichen', 'PER', ['type' => 'date', 'date' => '02-15'], 'SL:AV SV:M SPF:E', ['source' => 'STF', 'holiday_rule' => 'before', 'tasks' => ['Schülerzahlen übernehmen', 'Pensen zusammenstellen', 'Entwurf mit der Verwaltung abstimmen'], 'flow_template_code' => 'stellenplanung']],
            ['deadline', 'Pensenwünsche der Lehrpersonen melden', 'PER', ['type' => 'date', 'date' => '01-15'], 'LP:A SL:V', ['source' => 'STF', 'holiday_rule' => 'after']],
            ['task', 'Mitarbeitendengespräche führen', 'PER', ['type' => 'range', 'from' => '11-01', 'until' => '03-31'], 'SL:AV LP:M'],
            ['task', 'Eintritte vorbereiten', 'PER', $anchor('school_year_start', -6, 'weeks'), 'SV:A SL:V TICTS:M', ['flow_template_code' => 'eintritt', 'tasks' => ['Zugänge bestellen', 'Geräte bereitstellen', 'Willkommensmappe versenden']]],
            // Budget
            ['deadline', 'Budgeteingabe', 'FIN', ['type' => 'week', 'week' => 24], 'SL:A SV:V SPF:E', ['source' => 'GEM', 'tasks' => ['Bedarf der Fachschaften einholen', 'Offerten beilegen']]],
            ['task', 'Quartalsabschluss prüfen', 'FIN', ['type' => 'section', 'section' => 'quarter', 'at' => 'end', 'offset' => 10], 'SV:AV SL:M', ['holiday_rule' => 'after']],
            // Schulbetrieb
            ['task', 'Klassenlisten bereitstellen', 'SBT', $anchor('school_year_end', -2, 'months'), 'SV:AV KLP:M'],
            ['task', 'Stundenplan veröffentlichen', 'SBT', $anchor('summer_holidays_start', -4, 'weeks'), 'SL:AV LP:M'],
            ['occasion', 'Erster Schultag', 'SBT', $anchor('school_year_start'), 'KLP:A SL:V', ['starts_at' => '08:15', 'location' => 'Pausenplatz', 'participants' => [['participant_type' => 'everyone', 'label' => 'ganze Schule'], ['participant_type' => 'guardians', 'label' => 'Eltern der 1. Klassen']]]],
            ['task', 'Räume und Schlüssel kontrollieren', 'SBT', $anchor('autumn_holidays_end', 1), 'HD:AV', ['holiday_rule' => 'after']],
            // Lernende
            ['deadline', 'Zeugnisnoten eintragen', 'LER', $anchor('semester_end', -10), 'KLP:A SL:V', ['holiday_rule' => 'before']],
            ['task', 'Standortgespräche', 'LER', ['type' => 'range', 'from' => '11-15', 'until' => '12-18'], 'KLP:AV SL:M'],
            ['deadline', 'Anträge für das neue Schuljahr prüfen', 'LER', $anchor('second_semester_start', 14), 'SL:EV SV:A', ['holiday_rule' => 'after']],
            // Anlässe und Spezialwochen
            ['special_week', 'Projektwoche', 'ANL', ['type' => 'week', 'week' => 39], 'LP:A SL:V', ['participants' => $classes('1a', '1b', '2a', '2b'), 'tasks' => ['Themen wählen lassen', 'Räume zuteilen', 'Programm an die Eltern']]],
            ['special_week', 'Klassenlager', 'ANL', ['type' => 'week', 'week' => 22], 'KLP:AV SL:E', ['participants' => $classes('3a', '3b'), 'location' => 'Lagerhaus', 'tasks' => ['Unterkunft bestätigen', 'Einverständnis der Eltern einholen', 'Notfallkonzept abgeben']]],
            ['occasion', 'Sporttag', 'ANL', $anchor('summer_holidays_start', -18), 'LP:A SL:V HD:M', ['starts_at' => '08:00', 'ends_at' => '16:00', 'location' => 'Sportplatz', 'participants' => [['participant_type' => 'everyone', 'label' => 'ganze Schule']]]],
            ['occasion', 'Lichterabend', 'ANL', $anchor('christmas_holidays_start', -11), 'LP:A SL:V', ['starts_at' => '18:00', 'ends_at' => '20:00', 'location' => 'Pausenplatz', 'participants' => [['participant_type' => 'everyone', 'label' => 'ganze Schule'], ['participant_type' => 'guardians', 'label' => 'Eltern']]]],
            // Kommunikation
            ['occasion', 'Elternabend 1. Klassen', 'KOM', ['type' => 'week', 'week' => 37], 'KLP:A SL:V', ['starts_at' => '19:00', 'ends_at' => '20:30', 'participants' => [['participant_type' => 'guardians', 'label' => 'Eltern der 1. Klassen']]]],
            ['task', 'Quartalsbrief an die Eltern', 'KOM', ['type' => 'section', 'section' => 'quarter', 'at' => 'start', 'offset' => 7], 'SV:A SL:V', ['holiday_rule' => 'after']],
            ['occasion', 'Besuchsmorgen', 'KOM', ['type' => 'date', 'date' => '01-20'], 'LP:A SL:V', ['only_year' => $year + 1, 'starts_at' => '08:15', 'ends_at' => '11:45', 'holiday_rule' => 'after']],
            // ICT
            ['task', 'Bestand der Leihgeräte prüfen', 'ICT', ['type' => 'section', 'section' => 'semester', 'at' => 'start', 'offset' => 14], 'PICTS:V TICTS:A'],
            ['task', 'Lizenzen für das neue Schuljahr bestellen', 'ICT', ['type' => 'range', 'from' => '05-01', 'until' => '06-15'], 'TICTS:A SV:M SL:E'],
            ['meeting', 'ICT-Sprechstunde', 'ICT', ['type' => 'weekly', 'weekday' => 4], 'PICTS:AV LP:M', ['starts_at' => '12:30', 'ends_at' => '13:15', 'holiday_rule' => 'skip']],
            // Datenschutz und Sicherheit
            ['task', 'Konten des alten Schuljahrs aufräumen', 'SIC', $anchor('school_year_changeover'), 'TICTS:A SV:V'],
            ['task', 'Evakuationsübung', 'SIC', ['type' => 'week', 'week' => 20], 'HD:A SL:V LP:M', ['tasks' => ['Termin mit der Feuerwehr klären', 'Team informieren', 'Übung auswerten']]],
            ['task', 'Datensicherung stichprobenweise zurückspielen', 'SIC', ['type' => 'monthly', 'day' => 'last'], 'TICTS:AV', ['holiday_rule' => 'before']],
        ];
    }
}
