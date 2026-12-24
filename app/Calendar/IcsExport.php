<?php

namespace App\Calendar;

use App\Planner\Dates;
use DateTimeImmutable;
use DateTimeZone;

/**
 * iCalendar nach RFC 5545 (PLN-F-06, F-07). Uhrzeiten stehen in UTC, ganze Tage als Datum. Notizen gehen nicht mit:
 * die Datei verlässt den geschützten Bereich.
 */
final class IcsExport
{
    /** @param  list<CalendarItem>  $items */
    public static function render(array $items, string $name): string
    {
        $stamp = gmdate('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//EduKSX//Planner//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:'.self::text($name), 'X-WR-TIMEZONE:Europe/Zurich', 'REFRESH-INTERVAL;VALUE=DURATION:PT12H'];
        foreach ($items as $item) {
            $event = $item->event;
            $occurrence = $item->occurrence;
            // fester Schlüssel je Vorkommen: ein verschobener Termin ersetzt den bisherigen Eintrag
            array_push($lines, 'BEGIN:VEVENT', "UID:{$event->id}-{$occurrence->plannedOn}@eduksx-planner", 'DTSTAMP:'.$stamp, 'SEQUENCE:'.$event->lock_version);
            if ($event->starts_at !== null) {
                $lines[] = 'DTSTART:'.self::utc($occurrence->startsOn, $event->starts_at);
                $lines[] = 'DTEND:'.self::utc($occurrence->endsOn, $event->ends_at ?? $event->starts_at);
            } else {
                $lines[] = 'DTSTART;VALUE=DATE:'.str_replace('-', '', $occurrence->startsOn);
                $lines[] = 'DTEND;VALUE=DATE:'.str_replace('-', '', Dates::addDays($occurrence->endsOn, 1));
                $lines[] = 'TRANSP:TRANSPARENT';
            }
            $lines[] = 'SUMMARY:'.self::text($event->title);
            if ($event->location !== null) {
                $lines[] = 'LOCATION:'.self::text($event->location);
            }
            $lines[] = 'CATEGORIES:'.self::text($event->event_type->label()).','.self::text($event->area->name);
            $description = array_filter([$occurrence->note, $event->participants->pluck('label')->implode(', ')]);
            if ($description !== []) {
                $lines[] = 'DESCRIPTION:'.self::text(implode("\n", $description));
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function utc(string $date, string $time): string
    {
        return (new DateTimeImmutable("{$date} {$time}", new DateTimeZone('Europe/Zurich')))->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private static function text(string $value): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $value);
    }

    /** Zeilen höchstens 75 Bytes, ohne ein Zeichen zu zerschneiden. */
    private static function fold(string $line): string
    {
        $result = '';
        $limit = 75;
        while (strlen($line) > $limit) {
            $part = mb_strcut($line, 0, $limit, 'UTF-8');
            $result .= $part."\r\n ";
            $line = substr($line, strlen($part));
            $limit = 74;
        }

        return $result.$line;
    }
}
