<?php

return [
    // Mandant dieser Instanz (UUID); die Vorgabe gilt nur für Entwicklung und Test.
    'organization_id' => env('EDUKSX_ORGANIZATION_ID', '00000000-0000-7000-8000-000000000001'),

    // Name der Schule in der Seitenleiste, bis «connect» die Organisation führt.
    'school_name' => env('PLANNER_SCHOOL_NAME', 'Meine Schule'),

    'footer' => [
        'repository' => env('PLANNER_REPOSITORY_URL', 'https://github.com/MarkusKeller8200/EduKSX-Planner'),
        'issues' => env('PLANNER_ISSUES_URL', 'https://github.com/MarkusKeller8200/EduKSX-Planner/issues'),
        // Übersichtsseite und Sponsorseite; leer = kein Link in der Fusszeile
        'project_page' => env('PLANNER_PROJECT_PAGE_URL', 'https://markuskeller8200.github.io/EduKSX-Planner/'),
        'sponsor' => env('PLANNER_SPONSOR_URL', 'https://ko-fi.com/markussxch'),
        'build' => env('PLANNER_BUILD', ''),
    ],

    // Versionsstufe der laufenden Umgebung (App\Support\AppVersion)
    'version' => [
        'stage' => env('APP_STUFE', 'dev'),
        'dev' => env('APP_VERSION', ''),
    ],

    // Adresse von EduKSX-Flow für den Link auf Ablaufvorlagen (PLN-F-11); leer = nur der Code wird angezeigt.
    'flow_url' => rtrim((string) env('PLANNER_FLOW_URL', ''), '/'),

    // Der Kalender rechnet immer in dieser Zeitzone (PLN-NF-02).
    'timezone' => 'Europe/Zurich',

    // So lange bleiben gelöschte Termine und Konten wiederherstellbar (Tage, DB-Standard B3).
    'trash_days' => 30,
];
