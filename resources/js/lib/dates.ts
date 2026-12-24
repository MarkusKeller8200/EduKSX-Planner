import {
    dateParts,
    formatDayShort,
    isoWeek,
    MONTHS_DE,
    WEEKDAYS_SHORT_DE,
    weekday,
} from '@eduksx/ui';

/** «Mo, 15.02.2027» */
export function dayText(day: string): string {
    return `${WEEKDAYS_SHORT_DE[weekday(day)]}, ${formatDayShort(day)}`;
}

/** «Mo, 15.02.2027», «15.02.–19.02.2027» bzw. «21.12.2026–01.01.2027» */
export function rangeText(from: string, until: string): string {
    if (from === until) {
        return dayText(from);
    }
    const a = formatDayShort(from);

    return `${from.slice(0, 4) === until.slice(0, 4) ? a.slice(0, 6) : a}–${formatDayShort(until)}`;
}

/** «08:00–09:30», «ab 08:00» oder leer */
export function timeText(start: string | null, end: string | null): string {
    if (start === null) {
        return '';
    }

    return end === null ? `ab ${start}` : `${start}–${end}`;
}

/** «Februar 2027» */
export function monthText(day: string): string {
    const { y, m } = dateParts(day);

    return `${MONTHS_DE[m - 1]} ${y}`;
}

export function weekText(day: string): string {
    return `KW ${isoWeek(day)}`;
}

/** «1 Termin», «3 Termine» */
export function count(n: number, one: string, many: string): string {
    return `${n} ${n === 1 ? one : many}`;
}
