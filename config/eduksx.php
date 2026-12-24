<?php

use App\Support\PlannerSettings;

// Konfiguration von eduksx/core (Vorlage: vendor/eduksx/core/config/eduksx.php); nur, was der Planner anders setzt.

$scopes = [
    'planner:calendar.read' => 'Termine, Vorkommen, Ferien und Schultage lesen',
    'planner:calendar.write' => 'Termine anlegen, ändern und löschen',
    'planner:completions.write' => 'Vorkommen als erledigt vermerken',
    'planner:deadlines.write' => 'Fristen eines anderen Moduls melden',
];

return [
    'module' => 'planner',

    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Planner',
        'operation_mode' => 'isolated',
        'api_versions' => ['v1'],
        'scopes_offered' => array_keys($scopes),
        'scopes_required' => [],
        'roles' => [],
        'events_emitted' => [
            'planner.calendar_event.created', 'planner.calendar_event.updated', 'planner.calendar_event.deleted',
            'planner.calendar_completion.created', 'planner.calendar_completion.deleted',
            'planner.school_year.created', 'planner.school_year.updated', 'planner.school_year.deleted',
        ],
        'events_consumed' => [],
        'classification' => 'confidential',
        'data_license' => null,
        'standards' => ['db' => '1.5', 'api' => '1.3'],
        'urls' => [
            'openapi' => '/openapi/planner-v1.json',
            'docs' => '/api/docs',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Planner/security',
        ],
        'ui' => null,
    ],

    /*
    | Rechte und Rollen (KONZEPT-ROLLEN RO1–RO3). Geprüft wird immer das Recht, nie die Rolle. Rechte nur für die
    | Administration haben scope_action «admin», auch wenn sie nur lesen. Matrix: docs/ROLLEN-RECHTE.md.
    */
    'access' => [
        'abilities' => [
            'calendar.read' => ['scope_action' => 'read', 'label' => 'Kalender, Schuljahre und Kataloge ansehen, eigene Kalender-Abos führen'],
            'calendar.write' => ['scope_action' => 'write', 'label' => 'Termine anlegen, bearbeiten und in den Papierkorb legen'],
            'completions.write' => ['scope_action' => 'write', 'label' => 'Termine und Teilaufgaben als erledigt vermerken'],
            'school_years.write' => ['scope_action' => 'write', 'label' => 'Schuljahre, Ferien und freie Tage pflegen'],
            'deadlines.write' => ['scope_action' => 'write', 'label' => 'Fristen anderer Module melden (Schnittstelle)'],
            'catalogs.admin' => ['scope_action' => 'admin', 'label' => 'Bereiche, Rollen, Quellen und Zeitangaben pflegen'],
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration öffnen'],
            'users.manage' => ['scope_action' => 'admin', 'label' => 'Konten anlegen, sperren und Rollen vergeben'],
            'service_accounts.manage' => ['scope_action' => 'admin', 'label' => 'Servicekonten und Tokens verwalten'],
            'settings.write' => ['scope_action' => 'admin', 'label' => 'Einstellungen ändern'],
        ],
        'roles' => [
            'reader' => ['calendar.read'],
            'editor' => ['reader', 'calendar.write', 'completions.write', 'school_years.write', 'deadlines.write'],
            'admin' => ['editor', 'catalogs.admin', 'administration.access', 'users.manage', 'service_accounts.manage', 'settings.write'],
        ],
    ],

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],

    'settings' => ['table' => 'settings', 'definitions' => []],

    'logging' => [
        'mask_keys' => ['email', 'name', 'token', 'code', 'note', 'password'],
        'package' => [
            'public_key' => env('EDUKSX_SUPPORT_PUBLIC_KEY'),
            'sources' => null,
            'directory' => null,
            'max_days' => 31,
            'max_bytes' => 20 * 1024 * 1024,
            'retention_days' => 30,
        ],
    ],

    // Der Planner versendet keine E-Mails: die Tabelle mail_log entsteht nicht.
    'mail_log' => ['enabled' => false, 'table' => 'mail_log', 'retention_days' => 90, 'namespaces' => ['App\\Mail\\'], 'kinds' => []],

    'service_accounts' => [
        'ident' => ['enabled' => false, 'audience' => null, 'per_minute' => 120, 'organizations' => null, 'platform' => false],
        'technical_scopes' => [],
        'check_responsible' => false,
        'privileged_scopes' => null,
        'scopes' => $scopes,
        'scope_abilities' => [],
        'ability' => 'service_accounts.manage',
        'manage_all_ability' => 'service_accounts.manage',
        'legacy_prefixes' => [],
        'legacy_scopes' => [],
        'stored_aliases' => [],
        'models' => ['account' => null, 'token' => null, 'audit' => null],
        'tables' => ['accounts' => 'service_accounts', 'tokens' => 'service_account_tokens', 'audit' => 'service_account_audit'],
    ],

    /*
    | Anmeldung (KONZEPT-ANMELDUNG AN1): lokales Login mit zweitem Faktor. OIDC der Schule (AN12) und Passkeys (AN13)
    | folgen vor dem Echtbetrieb. Alle angemeldeten Seiten: 30 Minuten Leerlauf (AN5).
    */
    'auth' => [
        'local' => (bool) env('EDUKSX_AUTH_LOCAL', false),
        'admin_paths' => ['admin', 'admin/*'],
        'login_path' => '/anmelden',
        'password_blocklist' => env('EDUKSX_PASSWORD_BLOCKLIST'),
    ],

    'rate_limit' => ['api' => (int) env('EDUKSX_RATE_LIMIT_API', 120)],

    // Nur diese Seiten ohne Anmeldung und ohne Personendaten dürfen Suchmaschinen aufnehmen, und nur in der Produktion.
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/hilfe', '/versionen', '/entwickler', '/ki-hinweise', '/datenschutz', '/barrierefreiheit', '/lizenzen', '/rechtliches', '/impressum'],
        'asset_paths' => ['/build/'],
        'setting' => PlannerSettings::SEARCH_INDEX,
    ],

    'security_headers' => [
        'frame_src' => ["'self'"],
        'hsts' => 'max-age=31536000; includeSubDomains',
    ],
];
