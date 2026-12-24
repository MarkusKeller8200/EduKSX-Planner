<?php

use App\Models\User;

// Lokale Konten mit Pflicht zum zweiten Faktor; die Anmeldung über ident (OIDC) kommt später als weiterer Anbieter dazu.
return [
    'defaults' => ['guard' => 'web', 'passwords' => 'users'],

    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
    ],

    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => User::class],
    ],

    // Kein Zurücksetzen per Mail: das macht die Administration
    'passwords' => [],

    'password_timeout' => 10800,
];
