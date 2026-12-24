<?php

/*
| Ereignisse planner.* nach aussen (PLN-F-10): Tabelle outbox_events, Zustellung mit `planner:ereignisse-zustellen`.
| - target_url: Empfänger (nur https, ausser in Tests); leer = nichts senden
| - signing_keys: HMAC-Schlüssel für EduKSX-Signature, mindestens 32 Zeichen, mit Komma getrennt beim Wechsel
| - max_attempts: höchstens 12 (CHECK in der Datenbank), Wartezeit verdoppelt sich bis max_backoff_minutes
*/
return [
    'target_url' => rtrim((string) env('PLANNER_EVENTS_TARGET_URL', ''), '/'),
    'signing_keys' => array_values(array_filter(array_map('trim', explode(',', (string) env('PLANNER_EVENTS_SIGNING_KEYS', ''))))),
    'source' => (string) env('PLANNER_EVENTS_SOURCE', (string) env('APP_URL', 'http://localhost')),
    'timeout_seconds' => 10,
    'batch_size' => 100,
    'max_attempts' => 12,
    'max_backoff_minutes' => 360,
    'retention_delivered_days' => 30,
    'retention_pending_days' => 90,
];
