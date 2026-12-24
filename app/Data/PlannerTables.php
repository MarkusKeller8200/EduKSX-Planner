<?php

namespace App\Data;

use App\Calendar\DeadlineStatus;
use App\Calendar\EventType;
use App\Calendar\ParticipantType;
use App\Planner\HolidayRule;
use App\Planner\HolidayType;
use EduKSX\Core\Data\DataClass;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Data\Purposes;
use EduKSX\Core\Database\TableKind;
use EduKSX\Core\Database\TableKinds;
use Illuminate\Support\Facades\Schema;

/**
 * Verzeichnis aller eigenen Tabellen: Art, Beschreibung und Datenklasse je Spalte sowie Zweck und Löschfrist
 * (DB-Standard A3a, A8, B2, B9). Die Konformitätstests melden Lücken; die Historie (data_changes) hält Werte nur bei
 * internen Spalten fest.
 */
final class PlannerTables
{
    private const STANDARD = ['id', 'organization_id', 'created_at', 'updated_at', 'created_by_id', 'updated_by_id', 'lock_version', 'deleted_at', 'deleted_by_id'];

    public static function register(): void
    {
        $descriptions = [];
        $classes = [];
        foreach (self::tables() as $table => [$kind, $description, $columns]) {
            TableKinds::define([$table => $kind]);
            $descriptions[$table] = ['table' => $description, 'columns' => []];
            $classes[$table] = array_fill_keys(self::STANDARD, DataClass::Internal);
            foreach ($columns as $column => $value) {
                $class = DataClass::Internal;
                if (is_array($value) && end($value) instanceof DataClass) {
                    $class = array_pop($value);
                }
                $descriptions[$table]['columns'][$column] = $value;
                $classes[$table][$column] = $class;
            }
        }
        Descriptions::define($descriptions);
        DataClasses::define($classes);
        Purposes::define(self::purposes());
    }

    /**
     * Spalten, die auf ein Konto zeigen (`…_by_id`), je Tabelle.
     *
     * @return array<string, list<string>>
     */
    public static function userReferences(): array
    {
        $references = [];
        foreach ([...array_keys(self::tables()), 'settings'] as $table) {
            $references[$table] = array_values(array_intersect(['created_by_id', 'updated_by_id', 'deleted_by_id'], Schema::getColumnListing($table)));
        }

        return array_filter($references);
    }

    /** @return list<string> Tabellen mit eigener Historie in data_changes */
    public static function withHistory(): array
    {
        return array_keys(array_filter(self::tables(), fn (array $table): bool => $table[0] !== TableKind::Helper));
    }

    /** @return array<string, array{TableKind, array{string, string, string}, array<string, string|array<int, mixed>>}> */
    private static function tables(): array
    {
        $personal = DataClass::Personal;
        $secret = DataClass::Secret;
        $catalog = [
            'code' => 'Kürzel',
            'name' => 'Bezeichnung',
            'description' => 'Beschreibung',
            'color' => ['Farbe', 'Name einer Farbe aus EduKSX-UI'],
            'position' => 'Reihenfolge',
            'is_active' => ['Aktiv', 'steht beim Erfassen zur Auswahl'],
        ];

        return [
            'users' => [TableKind::Organization, ['Konten', 'Organisation', 'Benutzerverwaltung'], [
                'name' => ['Name', 'Anzeige im Menü und in der Benutzerverwaltung', $personal],
                'email' => ['E-Mail', 'Anmeldename', $personal],
                'password' => ['Passwort', 'Hash', $secret],
                'must_change_password' => ['Passwort ändern', 'nach einem Startpasswort der Administration'],
                'role' => ['Rolle', 'bestimmt die Rechte', ['reader' => 'Lesen', 'editor' => 'Planen', 'admin' => 'Administration']],
                'two_factor_secret' => ['Schlüssel zweiter Faktor', 'verschlüsselt', $secret],
                'two_factor_recovery_codes' => ['Wiederherstellungscodes', 'Hashes, verschlüsselt', $secret],
                'two_factor_confirmed_at' => 'zweiter Faktor bestätigt am',
                'two_factor_last_step' => ['letzter Zeitschritt', 'verhindert die doppelte Verwendung eines Codes'],
                'last_login_on' => ['letzte Anmeldung', 'nur der Tag', $personal],
                'disabled_at' => 'gesperrt am',
            ]],
            'school_years' => [TableKind::Organization, ['Schuljahre', 'Organisation', 'Schuljahre pflegen'], [
                'platform_id' => ['Plattform-ID', 'ID des Schuljahrs in connect, sobald es dieses Modul führt'],
                'name' => 'Bezeichnung',
                'starts_on' => 'erster Schultag',
                'ends_on' => 'letzter Schultag',
                'changeover_on' => ['Schuljahreswechsel', 'administrativer Wechsel, meist 1. August'],
                'first_semester_ends_on' => 'Ende 1. Semester',
                'second_semester_starts_on' => 'Beginn 2. Semester',
                'second_trimester_starts_on' => 'Beginn 2. Trimester',
                'third_trimester_starts_on' => 'Beginn 3. Trimester',
            ]],
            'school_holidays' => [TableKind::Organization, ['Ferien und freie Tage', 'Organisation', 'Schuljahre pflegen'], [
                'school_year_id' => 'Schuljahr',
                'name' => 'Bezeichnung',
                'holiday_type' => ['Art', 'bestimmt, ob Unterricht stattfindet', HolidayType::class],
                'anchor' => ['Ferienanker', 'verbindet Ferien mit Zeitregeln wie «Beginn Herbstferien»'],
                'valid_from' => 'erster Tag',
                'valid_until' => 'letzter Tag',
            ]],
            'calendar_areas' => [TableKind::Organization, ['Bereiche', 'Organisation', 'Kataloge'], $catalog],
            'calendar_roles' => [TableKind::Organization, ['Rollen der Beteiligung', 'Organisation', 'Kataloge; keine Personen'], $catalog],
            'calendar_sources' => [TableKind::Organization, ['Quellen', 'Organisation', 'Kataloge'], $catalog],
            'calendar_terms' => [TableKind::Organization, ['Zeitpunkte, Intervalle und Perioden', 'Organisation', 'Kataloge'], $catalog + [
                'term_type' => ['Art', 'Teil des Katalogs', ['anchor' => 'Zeitpunkt', 'interval' => 'Intervall', 'period' => 'Periode']],
                'rule_key' => ['Schlüssel der Zeitregel', 'fest, aus dem Programm'],
                'period_id' => ['Periode', 'Häufigkeit eines Intervalls'],
                'times_per_year' => ['Anzahl pro Jahr', 'nur bei Perioden'],
            ]],
            'calendar_events' => [TableKind::Organization, ['Termine', 'Organisation', 'Kalender'], [
                'event_type' => ['Art', 'Gliederung und Filter', EventType::class],
                'title' => 'Titel',
                'calendar_area_id' => 'Bereich',
                'calendar_source_id' => 'Quelle',
                'time_rule' => ['Zeitregel', 'JSON, Grundlage der berechneten Vorkommen'],
                'only_year' => 'nur im Jahr',
                'every_years' => 'alle n Jahre',
                'cycle_start_year' => 'erstes Jahr des Rhythmus',
                'holiday_rule' => ['Ferienregel', 'wenn der Termin auf einen freien Tag fällt', HolidayRule::class],
                'starts_at' => 'Beginn (Uhrzeit)',
                'ends_at' => 'Ende (Uhrzeit)',
                'location' => 'Ort',
                'flow_template_code' => ['Ablaufvorlage', 'Kennung in EduKSX-Flow'],
                'note' => ['Notiz', 'freier Text, ohne Angaben zu einzelnen Lernenden', $personal],
            ]],
            'calendar_event_roles' => [TableKind::Link, ['Beteiligung', 'Organisation', 'Kalender'], [
                'calendar_event_id' => 'Termin',
                'calendar_role_id' => 'Rolle',
                'executes' => ['A', 'ausführend'],
                'decides' => ['E', 'entscheidend'],
                'is_responsible' => ['V', 'verantwortlich'],
                'contributes' => ['M', 'mitwirkend'],
            ]],
            'calendar_event_tasks' => [TableKind::Organization, ['Teilaufgaben', 'Organisation', 'Kalender'], [
                'calendar_event_id' => 'Termin',
                'position' => 'Reihenfolge',
                'title' => 'Titel',
            ]],
            'calendar_event_participants' => [TableKind::Organization, ['Teilnehmende', 'Organisation', 'Kalender; nur Klassen und Gruppen'], [
                'calendar_event_id' => 'Termin',
                'participant_type' => ['Art', 'Klasse oder Gruppe', ParticipantType::class],
                'platform_id' => ['Plattform-ID', 'ID der Klasse in connect'],
                'label' => 'Bezeichnung',
            ]],
            'calendar_completions' => [TableKind::Organization, ['Erledigt-Vermerke', 'Organisation', 'Kalender'], [
                'calendar_event_id' => 'Termin',
                'occurrence_on' => ['Vorkommen', 'geplanter Tag nach der Zeitregel'],
                'calendar_event_task_id' => ['Teilaufgabe', 'leer = ganzer Termin'],
                'completed_on' => 'erledigt am',
            ]],
            'calendar_subscriptions' => [TableKind::Organization, ['Kalender-Abos', 'Organisation', 'Seite «Kalender-Abo»'], [
                'name' => ['Bezeichnung', 'z. B. Gerät, frei gewählt', $personal],
                'calendar_role_id' => ['Rolle', 'leer = alle Termine'],
                'token_hash' => ['Hash der Adresse', 'Zugriff auf das Abo', $secret],
                'last_used_on' => ['zuletzt abgerufen', 'nur der Tag', $personal],
                'revoked_at' => 'beendet am',
            ]],
            'external_deadlines' => [TableKind::Organization, ['Fristen anderer Module', 'Organisation', 'Schnittstelle'], [
                'source_module' => 'Modul',
                'source_reference' => ['Kennung', 'eindeutig im anderen Modul'],
                'title' => 'Titel',
                'due_on' => 'fällig am',
                'status' => ['Stand', 'vom anderen Modul gemeldet', DeadlineStatus::class],
                'calendar_event_id' => ['Termin', 'Auslöser des Ablaufs'],
                'occurrence_on' => 'Vorkommen',
            ]],
            'outbox_events' => [TableKind::Helper, ['Ausgehende Ereignisse', 'Instanz', 'Zustellung an andere Module, nur IDs'], [
                'type' => 'Art des Ereignisses',
                'subject_id' => 'Betroffenes Objekt',
                'payload' => ['Inhalt', 'nur IDs'],
                'occurred_at' => 'Zeitpunkt',
                'attempts' => 'Versuche',
                'next_attempt_at' => 'nächster Versuch',
                'delivered_at' => 'zugestellt am',
                'failed_at' => 'endgültig fehlgeschlagen am',
                'last_error' => ['Fehlercode', 'fester Code ohne Inhalt'],
            ]],
        ];
    }

    /**
     * Fristen nach DB-Standard B3 und B9 (DB-E15); rechtlich ZU PRÜFEN durch die Fachperson (KONZEPT-PLANNER G-04).
     *
     * @return array<string, array<string, mixed>>
     */
    private static function purposes(): array
    {
        $law = '§ 8 IDG Kanton Zürich, gesetzliche Aufgabe der Schule (ZU PRÜFEN)';
        $security = '§ 7 IDG Kanton Zürich (Informationssicherheit)';

        return [
            'calendar' => [
                'purpose' => 'Jahresplanung der Schule: Schuljahre, Ferien, Termine und Fristen mit Zuständigkeit je Rolle',
                'basis' => $law,
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende (nur als erfassende Person); keine Lernenden',
                'recipients' => 'Mitarbeitende mit Konto; berechtigte Module über die Schnittstelle',
                'retention' => 'bis zur Löschung durch die Schule; Papierkorb 30 Tage',
                'tables' => ['school_years', 'school_holidays', 'calendar_areas', 'calendar_roles', 'calendar_sources', 'calendar_terms', 'calendar_events', 'calendar_event_roles', 'calendar_event_tasks', 'calendar_event_participants', 'calendar_completions', 'external_deadlines'],
                'operations' => ['erfassen', 'ändern', 'lesen', 'exportieren', 'löschen'],
            ],
            'subscriptions' => [
                'purpose' => 'Kalender im eigenen Kalenderprogramm anzeigen',
                'basis' => $law,
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende',
                'recipients' => 'wer die geheime Adresse kennt',
                'retention' => 'bis zum Beenden, danach 30 Tage',
                'tables' => ['calendar_subscriptions'],
                'operations' => ['anlegen', 'abrufen', 'beenden', 'löschen'],
            ],
            'accounts' => [
                'purpose' => 'Anmeldung mit lokalem Konto und zweitem Faktor oder Passkey',
                'basis' => $security,
                'scope' => 'Organisation',
                'subjects' => 'Mitarbeitende',
                'recipients' => 'Administration der Schule',
                'retention' => 'bis zur Löschung durch die Administration beim Austritt; danach 30 Tage wiederherstellbar, auf Gesuch sofort gelöscht',
                'tables' => ['users', 'auth_passkeys'],
                'operations' => ['erfassen', 'ändern', 'sperren', 'löschen'],
            ],
            'operation' => [
                'purpose' => 'Betrieb und Nachvollziehbarkeit: Änderungen, Sicherheitsprotokoll, Einstellungen, Schnittstellen',
                'basis' => $security,
                'scope' => 'Organisation und Instanz',
                'subjects' => 'Mitarbeitende (nur Konto-ID)',
                'recipients' => 'Administration und Betrieb',
                'retention' => 'Sicherheitsprotokoll 1 Jahr; Ereignisse 30 Tage nach Zustellung, höchstens 90 Tage; Änderungen, solange das Objekt besteht',
                'tables' => ['data_changes', 'received_events', 'settings', 'security_events', 'security_target_ends', 'security_holds', 'security_hold_entries', 'security_hold_requests', 'service_accounts', 'service_account_tokens', 'service_account_audit', 'outbox_events'],
                'operations' => ['protokollieren', 'lesen', 'löschen nach Frist'],
            ],
        ];
    }
}
