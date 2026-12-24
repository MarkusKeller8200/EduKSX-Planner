<?php

// Das Modul hat keine Warteschlange: Ausgehende Ereignisse stehen in der Outbox (App\Outbox), der Zeitplan stellt sie zu.
return [
    'default' => env('QUEUE_CONNECTION', 'sync'),

    'connections' => [
        'sync' => ['driver' => 'sync'],
    ],

    'failed' => ['driver' => 'null'],
];
