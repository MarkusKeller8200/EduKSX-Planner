import {
    addDays,
    cn,
    dateParts,
    daysBetween,
    isoWeek,
    MONTHS_DE,
    startOfWeek,
    VALUE_COLOR_CLASSES,
} from '@eduksx/ui';
import { Check } from '@eduksx/ui/lucide';
import { useEffect, useRef } from 'react';
import { statusLabel } from '@/components/status-badge';
import { rangeText } from '@/lib/dates';
import type {
    CatalogEntry,
    Deadline,
    EventInfo,
    Item,
    Mark,
} from '@/types/calendar';

const DAY = 4.6;
const ROW = 26;
const LANE_LABEL = 168;
const LETTER = 6.6;

type Bar = {
    item: Item;
    event: EventInfo;
    left: number;
    width: number;
    row: number;
    inside: boolean;
};

/**
 * Zeitleiste (PLN-F-05): Bereiche als Zeilen, das Jahr in Kalenderwochen als Spalten. Kurze Termine stehen als Punkt mit
 * Text daneben, lange als Balken; überlappende rücken in eine weitere Zeile. Ferien liegen als Fläche dahinter.
 */
export default function YearTimeline({
    from,
    until,
    today,
    items,
    events,
    areas,
    marks,
    deadlines,
    onSelect,
}: {
    from: string;
    until: string;
    today: string;
    items: Item[];
    events: Record<string, EventInfo>;
    areas: CatalogEntry[];
    marks: Mark[];
    deadlines: Deadline[];
    onSelect: (item: Item) => void;
}) {
    const scroller = useRef<HTMLDivElement>(null);
    const days = daysBetween(from, until) + 1;
    const width = Math.round(days * DAY);
    const x = (day: string): number =>
        Math.max(0, Math.min(days, daysBetween(from, day))) * DAY;
    const showsToday = today >= from && today <= until;

    // beim Öffnen zum heutigen Tag rollen, nicht die ganze Seite
    useEffect(() => {
        if (showsToday && scroller.current) {
            scroller.current.scrollLeft = Math.max(0, x(today) - 120);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [from, until]);

    const lanes = areas
        .map((area) => ({
            area,
            ...pack(
                items.filter(
                    (item) => events[item.event_id]?.area_id === area.id,
                ),
                events,
                x,
                width,
            ),
        }))
        .filter((lane) => lane.bars.length > 0);
    const breaks = marks.filter((mark) => mark.kind === 'ferien');

    return (
        <div
            ref={scroller}
            role="group"
            aria-label="Zeitleiste, waagrecht scrollbar"
            // eslint-disable-next-line jsx-a11y/no-noninteractive-tabindex -- Scrollbereich braucht die Tastatur (WCAG 2.1.1)
            tabIndex={0}
            className="relative isolate overflow-x-auto rounded-lg border border-border bg-card focus-visible:outline-2 focus-visible:outline-ring"
        >
            <div className="relative" style={{ width: width + LANE_LABEL }}>
                <div
                    className="pointer-events-none absolute inset-y-0 right-0"
                    style={{ left: LANE_LABEL }}
                    aria-hidden
                >
                    {breaks.map((mark) => (
                        <div
                            key={mark.start + mark.label}
                            className="absolute inset-y-0 bg-muted"
                            style={{
                                left: x(mark.start),
                                width: x(addDays(mark.end, 1)) - x(mark.start),
                            }}
                        />
                    ))}
                    {months(from, until).map((day) => (
                        <div
                            key={day}
                            className="absolute inset-y-0 border-l border-border"
                            style={{ left: x(day) }}
                        />
                    ))}
                    {showsToday ? (
                        <div
                            className="absolute inset-y-0 z-10 border-l-2 border-primary-mark"
                            style={{ left: x(today) }}
                        />
                    ) : null}
                </div>

                <Header
                    from={from}
                    until={until}
                    x={x}
                    breaks={breaks}
                    today={showsToday ? today : null}
                />

                {lanes.map(({ area, bars, rows }) => (
                    <section
                        key={area.id}
                        aria-label={area.name}
                        className="relative flex border-t border-border"
                    >
                        <h3
                            className="sticky left-0 z-20 flex shrink-0 items-start gap-2 border-r border-border bg-card px-3 py-2 text-sm font-medium"
                            style={{ width: LANE_LABEL }}
                        >
                            <span
                                aria-hidden
                                className={cn(
                                    'mt-1.5 size-2 shrink-0 rounded-full',
                                    VALUE_COLOR_CLASSES[area.color].dot,
                                )}
                            />
                            {area.name}
                        </h3>
                        <ul
                            className="relative flex-1"
                            style={{ height: rows * ROW + 10 }}
                        >
                            {bars.map((bar) => (
                                <li
                                    key={bar.item.key}
                                    className="absolute"
                                    style={{
                                        left: bar.left,
                                        top: 5 + bar.row * ROW,
                                    }}
                                >
                                    <BarButton
                                        bar={bar}
                                        area={area}
                                        onSelect={onSelect}
                                    />
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}

                {deadlines.length > 0 ? (
                    <section
                        aria-label="Fristen anderer Module"
                        className="relative flex border-t border-border"
                    >
                        <h3
                            className="sticky left-0 z-20 shrink-0 border-r border-border bg-card px-3 py-2 text-sm font-medium"
                            style={{ width: LANE_LABEL }}
                        >
                            Fristen anderer Module
                        </h3>
                        <ul className="relative flex-1" style={{ height: 36 }}>
                            {deadlines.map((deadline) => (
                                <li
                                    key={deadline.id}
                                    className="absolute top-3"
                                    style={{ left: x(deadline.due_on) }}
                                    title={`${deadline.title}, ${rangeText(deadline.due_on, deadline.due_on)}`}
                                >
                                    <span
                                        aria-hidden
                                        className={cn(
                                            'block size-3 rotate-45 border border-card',
                                            deadline.overdue
                                                ? 'bg-destructive'
                                                : 'bg-info',
                                        )}
                                    />
                                    <span className="sr-only">
                                        {deadline.title},{' '}
                                        {rangeText(
                                            deadline.due_on,
                                            deadline.due_on,
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}
            </div>
        </div>
    );
}

function BarButton({
    bar,
    area,
    onSelect,
}: {
    bar: Bar;
    area: CatalogEntry;
    onSelect: (item: Item) => void;
}) {
    const { item, event, inside } = bar;
    const colors = VALUE_COLOR_CLASSES[area.color];
    const done = item.status === 'done';
    const text = (
        <span className={cn('truncate', done && 'line-through')}>
            {event.title}
            {item.series_count > 1 ? ` (${item.series_count}×)` : ''}
        </span>
    );
    const mark = done ? (
        <Check aria-hidden className="size-3 shrink-0" />
    ) : item.status === 'overdue' ? (
        <span aria-hidden className="shrink-0 font-bold text-destructive">
            !
        </span>
    ) : null;

    return (
        <button
            type="button"
            onClick={() => onSelect(item)}
            aria-label={`${event.title}, ${rangeText(item.starts_on, item.ends_on)}, ${statusLabel(item.status)}${item.series_count > 1 ? `, ${item.series_count}-mal im Zeitraum` : ''}`}
            title={`${event.title}, ${rangeText(item.starts_on, item.ends_on)} (${event.rule})`}
            className="flex h-6 cursor-pointer items-center gap-1 rounded-sm text-xs whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring"
        >
            {inside ? (
                <span
                    className={cn(
                        'flex h-5 items-center gap-1 rounded-sm px-1.5',
                        colors.badge,
                        item.status === 'overdue' && 'ring-1 ring-destructive',
                    )}
                    style={{ width: bar.width }}
                >
                    {mark}
                    {text}
                </span>
            ) : (
                <>
                    <span
                        aria-hidden
                        className={cn('h-3 shrink-0 rounded-full', colors.dot)}
                        style={{ width: Math.max(bar.width, 8) }}
                    />
                    {mark}
                    {text}
                </>
            )}
        </button>
    );
}

function Header({
    from,
    until,
    x,
    breaks,
    today,
}: {
    from: string;
    until: string;
    x: (day: string) => number;
    breaks: Mark[];
    today: string | null;
}) {
    const weeks: string[] = [];
    for (let day = startOfWeek(from); day <= until; day = addDays(day, 7)) {
        weeks.push(day);
    }

    return (
        <div
            aria-hidden
            className="relative text-xs text-muted-foreground"
            style={{ height: 62, marginLeft: LANE_LABEL }}
        >
            {months(from, until).map((day) => (
                <span
                    key={day}
                    className="absolute top-1 pl-1.5 text-sm font-medium text-foreground"
                    style={{ left: x(day) }}
                >
                    {MONTHS_DE[dateParts(day).m - 1]}{' '}
                    {dateParts(day).m === 1 || day === from
                        ? dateParts(day).y
                        : ''}
                </span>
            ))}
            {weeks.map((day) => (
                <span
                    key={day}
                    className="absolute top-6.5 w-8 text-center tabular-nums"
                    style={{ left: x(day) }}
                >
                    {day < from ? '' : isoWeek(day)}
                </span>
            ))}
            {breaks.map((mark) => (
                <span
                    key={mark.start + mark.label}
                    className="absolute top-11 truncate pl-1"
                    style={{
                        left: x(mark.start),
                        maxWidth: Math.max(80, x(mark.end) - x(mark.start)),
                    }}
                >
                    {mark.label}
                </span>
            ))}
            {today ? (
                <span
                    className="absolute top-1 z-10 -translate-x-full rounded-sm bg-primary px-1 text-primary-foreground"
                    style={{ left: x(today) }}
                >
                    heute
                </span>
            ) : null}
        </div>
    );
}

/** Monatserste im Zeitraum */
function months(from: string, until: string): string[] {
    const list: string[] = [];
    let { y, m } = dateParts(from);
    for (;;) {
        const day = `${y}-${String(m).padStart(2, '0')}-01`;
        if (day > until) {
            return list;
        }
        if (day >= from) {
            list.push(day);
        }
        m = m === 12 ? 1 : m + 1;
        y = m === 1 ? y + 1 : y;
    }
}

/** Verteilt die Termine einer Zeile so, dass sich weder Balken noch Texte überdecken. */
function pack(
    items: Item[],
    events: Record<string, EventInfo>,
    x: (day: string) => number,
    total: number,
): { bars: Bar[]; rows: number } {
    const ends: number[] = [];
    const bars: Bar[] = [];
    for (const item of items) {
        const event = events[item.event_id];
        if (!event) {
            continue;
        }
        const text =
            (event.title.length + (item.series_count > 1 ? 6 : 0)) * LETTER +
            22;
        const start = x(item.starts_on);
        const width = Math.max(x(addDays(item.ends_on, 1)) - start, DAY);
        const inside = width >= Math.min(text, 90);
        const needed = inside ? width : width + text;
        // am rechten Rand rückt der Text nach links, damit er lesbar bleibt
        const left = inside
            ? start
            : Math.max(0, Math.min(start, total - needed));
        let row = ends.findIndex((end) => end + 6 <= left);
        if (row === -1) {
            row = ends.length;
        }
        ends[row] = left + needed;
        bars.push({ item, event, left, width, row, inside });
    }

    return { bars, rows: Math.max(1, ends.length) };
}
