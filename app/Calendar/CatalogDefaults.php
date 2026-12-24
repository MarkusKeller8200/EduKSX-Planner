<?php

namespace App\Calendar;

use App\Models\CalendarArea;
use App\Models\CalendarRole;
use App\Models\CalendarSource;
use App\Models\CalendarTerm;
use App\Planner\TimeRule;
use Illuminate\Support\Facades\DB;

/**
 * Kataloge ab Werk (PLN-F-13). Ein Eintrag entsteht nur, wenn sein Kürzel bzw. sein Regelschlüssel noch fehlt;
 * Änderungen der Schule bleiben. Bereiche, Rollen und Quellen entstehen nur in einem leeren Katalog.
 */
final class CatalogDefaults
{
    private const AREAS = [
        ['FUE', 'Führung und Organisation', 'violet'], ['PER', 'Personal', 'indigo'], ['FIN', 'Budget und Finanzen', 'amber'],
        ['SBT', 'Schulbetrieb', 'brand'], ['PAE', 'Pädagogik und Schulentwicklung', 'emerald'], ['LER', 'Lernende', 'teal'],
        ['ANL', 'Anlässe und Spezialwochen', 'orange'], ['KOM', 'Kommunikation und Eltern', 'sky'], ['ICT', 'ICT und Digitalisierung', 'cyan'],
        ['SIC', 'Datenschutz und Sicherheit', 'rose'],
    ];

    private const ROLES = [
        ['SPF', 'Schulpflege', 'violet'], ['SL', 'Schulleitung', 'brand'], ['SK', 'Schulkonferenz', 'indigo'], ['SV', 'Schulverwaltung', 'sky'],
        ['KLP', 'Klassenlehrpersonen', 'emerald'], ['LP', 'Lehrpersonen', 'teal'], ['PICTS', 'Pädagogischer ICT-Support', 'cyan'],
        ['TICTS', 'Technischer ICT-Support', 'slate'], ['HD', 'Hausdienst', 'amber'],
    ];

    private const SOURCES = [['JP', 'Jahresplanung', 'brand'], ['GEM', 'Gemeinde und Schulpflege', 'violet'], ['KT', 'Kanton', 'slate'], ['STF', 'Einsatzplanung', 'orange']];

    /** Kürzel, Name, Anzahl pro Jahr, Beschreibung */
    private const PERIODS = [
        ['T', 'Tage', 365, 'jeden Kalendertag'], ['ST', 'Schultage', 190, 'rund 38 Schulwochen'], ['AT', 'Arbeitstage', 250, 'Montag bis Freitag ohne Feiertage'],
        ['W', 'Wochen', 52, 'jede Woche'], ['SW', 'Schulwochen', 39, 'nur während des Schulbetriebs'], ['M', 'Monate', 12, 'jeden Monat'],
        ['Q', 'Quartal', 4, 'vier Mal im Jahr'], ['TRI', 'Trimester', 3, 'drei Mal im Jahr'], ['S', 'Semester', 2, 'zwei Mal im Jahr'], ['J', 'Jahr', 1, 'einmal im Jahr'],
        ['2J', 'alle 2 Jahre', 0.5, 'über «alle n Jahre» am Termin'], ['3J', 'alle 3 Jahre', 0.3333, 'über «alle n Jahre» am Termin'],
        ['4J', 'alle 4 Jahre', 0.25, 'über «alle n Jahre» am Termin'], ['5J', 'alle 5 Jahre', 0.2, 'über «alle n Jahre» am Termin'],
    ];

    /** Art der Zeitregel → Kürzel, Periode, Beschreibung */
    private const INTERVALS = [
        'date' => ['DAT', 'J', 'fester Tag im Jahr, z. B. 15. Februar'],
        'range' => ['ZR', 'J', 'von einem Tag bis zu einem anderen, auch über den Jahreswechsel'],
        'week' => ['KW', 'J', 'Montag bis Freitag einer Kalenderwoche'],
        'quarter' => ['QJ', 'J', 'ein ganzes Quartal'],
        'anchor' => ['BEZ', 'J', 'z. B. zwei Monate vor Schuljahresende oder am Ende der Herbstferien'],
        'section' => ['ABS', null, 'Beginn, Ende oder ganzer Abschnitt'],
        'monthly' => ['M', 'M', 'jeden Monat am selben Tag oder am letzten Tag'],
        'weekly' => ['W', 'W', 'jede Woche am selben Wochentag'],
        'daily' => ['T', 'T', 'jeden Kalendertag'],
        'weekdays' => ['WT', null, 'Montag bis Freitag, auch an Feiertagen'],
        'weekend' => ['WE', null, 'Samstag und Sonntag'],
        'workdays' => ['AT', 'AT', 'Montag bis Freitag ohne Feiertage des Kantons Zürich; Ferien zählen mit'],
        'school_days' => ['ST', 'ST', 'Tage mit Unterricht, ohne Ferien und freie Tage'],
    ];

    private const ANCHOR_CODES = [
        'school_year_changeover' => 'SJW', 'school_year_start' => 'SJB', 'first_semester_end' => 'SE1', 'second_semester_start' => 'SW', 'semester_end' => 'SE', 'school_year_end' => 'SJE',
        'autumn_holidays_start' => 'HFB', 'autumn_holidays_end' => 'HFE', 'christmas_holidays_start' => 'WFB', 'christmas_holidays_end' => 'WFE', 'sports_holidays_start' => 'SFB', 'sports_holidays_end' => 'SFE',
        'spring_holidays_start' => 'FFB', 'spring_holidays_end' => 'FFE', 'summer_holidays_start' => 'SOB', 'summer_holidays_end' => 'SOE',
    ];

    public static function install(): void
    {
        DB::transaction(function (): void {
            foreach ([[CalendarArea::class, self::AREAS], [CalendarRole::class, self::ROLES], [CalendarSource::class, self::SOURCES]] as [$model, $rows]) {
                if ($model::query()->exists()) {
                    continue;
                }
                foreach ($rows as $i => [$code, $name, $color]) {
                    $model::query()->create(['code' => $code, 'name' => $name, 'color' => $color, 'position' => 10 * ($i + 1)]);
                }
            }
            $periods = [];
            foreach (self::PERIODS as $i => [$code, $name, $times, $description]) {
                $periods[$code] = CalendarTerm::query()->firstOrCreate(['term_type' => 'period', 'code' => $code], ['name' => $name, 'times_per_year' => $times, 'description' => $description, 'position' => 10 * ($i + 1)])->id;
            }
            $position = 0;
            foreach (self::INTERVALS as $key => [$code, $period, $description]) {
                self::term('interval', $key, $code, TimeRule::TYPES[$key], $description, $position += 10, $periods[$period ?? ''] ?? null);
            }
            $position = 0;
            foreach (TimeRule::ANCHORS as $key => $name) {
                self::term('anchor', $key, self::ANCHOR_CODES[$key], $name, null, $position += 10, null);
            }
        });
    }

    private static function term(string $type, string $key, string $code, string $name, ?string $description, int $position, ?string $periodId): void
    {
        CalendarTerm::query()->firstOrCreate(['term_type' => $type, 'rule_key' => $key], ['code' => $code, 'name' => $name, 'description' => $description, 'position' => $position, 'period_id' => $periodId]);
    }
}
