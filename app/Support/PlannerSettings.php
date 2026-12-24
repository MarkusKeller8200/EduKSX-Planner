<?php

namespace App\Support;

use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Settings\Settings;

/** Einstellungen der Administration über den Baustein Settings von eduksx/core. */
final class PlannerSettings
{
    public const SEARCH_INDEX = 'search.index_enabled';

    public const SCHOOL_NAME = 'school.name';

    public const UPCOMING_DAYS = 'calendar.upcoming_days';

    /** Angaben zur Betreiberin auf der Seite «Impressum» (MV8 W8): Feld der Seite → Einstellung */
    public const OPERATOR = ['name' => 'operator.name', 'address' => 'operator.address', 'contact' => 'operator.contact', 'privacy' => 'operator.privacy_contact'];

    /** Diese Einstellungen zeigt die Seite «Einstellungen». */
    public const EDITABLE = [self::SCHOOL_NAME, self::UPCOMING_DAYS, ...self::OPERATOR, self::SEARCH_INDEX];

    public static function define(Settings $settings): void
    {
        $settings->define(self::SCHOOL_NAME, [
            'type' => 'text', 'label' => 'Name der Schule', 'group' => 'Schule', 'default' => (string) config('planner.school_name'), 'max' => 80,
            'hint' => 'Steht in der Seitenleiste und im Kalender-Abo.',
        ]);
        $settings->define(self::UPCOMING_DAYS, [
            'type' => 'int', 'label' => 'Vorschau auf kommende Termine', 'group' => 'Kalender', 'default' => 28, 'min' => 1, 'max' => 120, 'unit' => 'Tage',
            'hint' => 'So viele Tage vor dem Termin.',
        ]);
        foreach ([
            'name' => ['Name der Betreiberin', 'Zum Beispiel die Schulgemeinde.'],
            'address' => ['Anschrift', 'Strasse, Postleitzahl und Ort.'],
            'contact' => ['Kontakt', 'E-Mail oder Telefon einer Stelle, nicht einer Person.'],
            'privacy' => ['Kontakt für den Datenschutz', 'An diese Stelle wenden sich Personen mit Fragen zu ihren Daten.'],
        ] as $field => [$label, $hint]) {
            $settings->define(self::OPERATOR[$field], ['type' => 'text', 'label' => $label, 'group' => 'Impressum', 'default' => '', 'max' => 200, 'hint' => $hint]);
        }
        $settings->define(self::SEARCH_INDEX, [
            'type' => 'bool', 'label' => 'Öffentliche Seiten in Suchmaschinen', 'group' => 'Öffentliche Seiten', 'default' => false,
            'hint' => 'Betrifft nur Hilfe, Versionen und rechtliche Seiten, nie den Kalender.',
        ]);
        if (config('eduksx.auth.local')) {
            LocalLogin::register($settings);
        }
    }
}
