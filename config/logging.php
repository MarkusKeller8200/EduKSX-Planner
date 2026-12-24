<?php

use EduKSX\Core\Logging\UseEduksxFormat;
use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Processor\PsrLogMessageProcessor;

// Jeder Kanal maskiert Personendaten mit dem Format von eduksx/core (KONZEPT-PROTOKOLLIERUNG §6).
return [
    'default' => env('LOG_CHANNEL', 'stack'),

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    'channels' => [
        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'single')),
            'ignore_exceptions' => false,
            'tap' => [UseEduksxFormat::class],
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
            'tap' => [UseEduksxFormat::class],
        ],

        // Kanal des Images
        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => ['stream' => 'php://stderr'],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
            'tap' => [UseEduksxFormat::class],
        ],

        'null' => ['driver' => 'monolog', 'handler' => NullHandler::class],

        'emergency' => ['path' => storage_path('logs/laravel.log')],
    ],
];
