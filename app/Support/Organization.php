<?php

namespace App\Support;

use RuntimeException;

/**
 * Organisation (Mandant) der laufenden Anfrage bzw. des laufenden Befehls. Betriebsart «eine Schule, eine Instanz»:
 * Es gilt die Organisation aus der Umgebung (EDUKSX_ORGANIZATION_ID). Tests und die Kalender-Abos setzen sie ausdrücklich.
 */
final class Organization
{
    private static ?string $current = null;

    public static function id(): string
    {
        return self::$current ?? self::instanceId();
    }

    public static function current(): ?string
    {
        return self::$current;
    }

    public static function instanceId(): string
    {
        $id = strtolower((string) config('planner.organization_id'));
        if ($id === '') {
            throw new RuntimeException('EDUKSX_ORGANIZATION_ID fehlt.');
        }

        return $id;
    }

    /** null = zurück zur Organisation der Instanz. */
    public static function set(?string $id): void
    {
        self::$current = $id === null || $id === '' ? null : strtolower($id);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(string $id, callable $callback): mixed
    {
        $previous = self::$current;
        self::set($id);
        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }
}
