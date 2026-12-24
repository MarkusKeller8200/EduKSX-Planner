import { Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    addMonths,
    Button,
    buttonClasses,
    CalendarView,
    Card,
    CardContent,
    CardHeader,
    EmptyState,
    IconButton,
    dateParts,
    ToggleGroup,
} from '@eduksx/ui';
import type { CalendarEvent, CalendarViewMode } from '@eduksx/ui';
import {
    CalendarPlus,
    ChevronLeft,
    ChevronRight,
    Download,
} from '@eduksx/ui/lucide';
import { useRef, useState } from 'react';
import DeadlineList, { moduleName } from '@/components/deadline-list';
import EventList from '@/components/event-list';
import FilterBar, { filterCount } from '@/components/filter-bar';
import type { Filter } from '@/components/filter-bar';
import OccurrenceSheet from '@/components/occurrence-sheet';
import YearTimeline from '@/components/year-timeline';
import AppLayout from '@/layouts/app-layout';
import { count, monthText } from '@/lib/dates';
import type {
    Catalogs,
    Deadline,
    EventInfo,
    Item,
    Mark,
} from '@/types/calendar';
import type { SharedProps } from '@/types/shared';

type View = 'zeitleiste' | 'liste' | 'quartale' | CalendarViewMode;
type Period = {
    date: string;
    year: number;
    basis: 'schuljahr' | 'kalender';
    from: string;
    until: string;
    today: string;
};
type Query = {
    ansicht: View;
    datum: string;
    jahr: number;
    basis: Period['basis'];
} & Filter;

const CALENDAR_VIEWS: View[] = ['jahr', 'monat', 'woche', 'tag'];
const TABS: { value: string; label: string }[] = [
    { value: 'zeitleiste', label: 'Zeitleiste' },
    { value: 'monat', label: 'Kalender' },
    { value: 'liste', label: 'Liste' },
    { value: 'quartale', label: 'Quartale' },
];

/** Kalender mit allen Ansichten (PLN-F-05, F-06). Ansicht, Zeitraum und Filter stehen in der Adresse. */
export default function CalendarIndex({
    view,
    period,
    filter,
    items,
    events,
    marks,
    deadlines,
    catalogs,
    types,
    rule_groups: ruleGroups,
    without_occurrence: withoutOccurrence,
}: {
    view: View;
    period: Period;
    filter: Filter;
    items: Item[];
    events: Record<string, EventInfo>;
    marks: Mark[];
    deadlines: Deadline[];
    catalogs: Catalogs;
    types: Record<string, string>;
    rule_groups: Record<string, string>;
    without_occurrence: number;
}) {
    const can = usePage<SharedProps>().props.auth?.can ?? {};
    const [selected, setSelected] = useState<string | null>(null);
    const calendar = CALENDAR_VIEWS.includes(view);
    const query: Query = {
        ansicht: view,
        datum: period.date,
        jahr: period.year,
        basis: period.basis,
        ...filter,
    };
    const go = useGo(query);
    const item = items.find((entry) => entry.key === selected) ?? null;
    const event = item ? events[item.event_id] : undefined;
    const area = event
        ? catalogs.areas.find((entry) => entry.id === event.area_id)
        : undefined;
    const empty = items.length === 0 && deadlines.length === 0;

    return (
        <AppLayout
            title="Kalender"
            actions={
                <>
                    <a
                        href={`/kalender/export?${toSearch(query)}`}
                        className={buttonClasses({ variant: 'outline' })}
                        download
                    >
                        <Download aria-hidden className="size-4" />
                        Export (ICS)
                    </a>
                    {can['calendar.write'] ? (
                        <Link
                            href={
                                calendar
                                    ? `/termine/neu?datum=${period.date}`
                                    : '/termine/neu'
                            }
                            className={buttonClasses()}
                        >
                            <CalendarPlus aria-hidden className="size-4" />
                            Neuer Termin
                        </Link>
                    ) : null}
                </>
            }
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <ToggleGroup
                    label="Ansicht"
                    options={TABS}
                    value={calendar ? 'monat' : view}
                    onChange={(value) => go({ ansicht: value as View })}
                />
                {calendar ? null : (
                    <YearNavigation period={period} onChange={go} />
                )}
            </div>

            <FilterBar
                filter={filter}
                catalogs={catalogs}
                types={types}
                ruleGroups={ruleGroups}
                onChange={go}
            />

            {withoutOccurrence > 0 ? (
                <Alert variant="info">
                    {count(withoutOccurrence, 'Termin kommt', 'Termine kommen')}{' '}
                    in diesem Zeitraum nicht vor, zum Beispiel weil er nicht
                    jedes Jahr stattfindet oder das passende Schuljahr mit
                    Ferien und Semestern noch fehlt.
                </Alert>
            ) : null}

            {calendar ? (
                <CalendarView
                    view={view as CalendarViewMode}
                    onViewChange={(value) => go({ ansicht: value })}
                    date={period.date}
                    onDateChange={(date) => go({ datum: date })}
                    events={calendarEvents(items, events, catalogs, deadlines)}
                    marks={marks}
                    today={period.today}
                    onEventSelect={({ event: entry }) => {
                        if (entry.id.startsWith('frist:')) {
                            const deadline = deadlines.find(
                                ({ id }) => `frist:${id}` === entry.id,
                            );
                            if (deadline?.event_id) {
                                router.visit(`/termine/${deadline.event_id}`);
                            }

                            return;
                        }
                        setSelected(entry.id);
                    }}
                />
            ) : empty ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            title="Keine Termine gefunden"
                            description={
                                filterCount(filter) > 0
                                    ? 'Mit diesen Filtern gibt es im gewählten Zeitraum nichts.'
                                    : 'Im gewählten Zeitraum ist nichts geplant.'
                            }
                        />
                    </CardContent>
                </Card>
            ) : view === 'zeitleiste' ? (
                <YearTimeline
                    from={period.from}
                    until={period.until}
                    today={period.today}
                    items={items}
                    events={events}
                    areas={catalogs.areas}
                    marks={marks}
                    deadlines={deadlines}
                    onSelect={(entry) => setSelected(entry.key)}
                />
            ) : view === 'liste' ? (
                <Months items={items} events={events} catalogs={catalogs} />
            ) : (
                <Quarters
                    period={period}
                    items={items}
                    events={events}
                    catalogs={catalogs}
                />
            )}

            {!calendar && view !== 'zeitleiste' && deadlines.length > 0 ? (
                <section
                    aria-labelledby="fristen"
                    className="flex flex-col gap-3"
                >
                    <h2 id="fristen" className="text-lg font-semibold">
                        Fristen anderer Module
                    </h2>
                    <DeadlineList
                        deadlines={deadlines}
                        label="Fristen anderer Module"
                    />
                </section>
            ) : null}

            <OccurrenceSheet
                item={item}
                event={event}
                area={area}
                onClose={() => setSelected(null)}
            />
        </AppLayout>
    );
}

/** Sammelt Änderungen eines Klicks (der Kalender meldet Tag und Ansicht getrennt) und lädt danach einmal. */
function useGo(query: Query): (changes: Partial<Query>) => void {
    const pending = useRef<Partial<Query> | null>(null);

    return (changes) => {
        if (pending.current) {
            Object.assign(pending.current, changes);

            return;
        }
        pending.current = { ...changes };
        queueMicrotask(() => {
            const next = { ...query, ...pending.current };
            pending.current = null;
            router.get(
                `/kalender?${toSearch(next)}`,
                {},
                { preserveState: true, preserveScroll: true },
            );
        });
    };
}

function toSearch(query: Query): string {
    const calendar = CALENDAR_VIEWS.includes(query.ansicht);
    const params = new URLSearchParams();
    for (const [key, value] of Object.entries(query)) {
        const unused = calendar
            ? key === 'jahr' || key === 'basis'
            : key === 'datum';
        if (value && !unused) {
            params.set(key, value === true ? '1' : String(value));
        }
    }

    return params.toString();
}

function YearNavigation({
    period,
    onChange,
}: {
    period: Period;
    onChange: (changes: Partial<Query>) => void;
}) {
    const school = period.basis === 'schuljahr';
    const label = school
        ? `Schuljahr ${period.year}/${String(period.year + 1).slice(2)}`
        : `Kalenderjahr ${period.year}`;
    const { y, m } = dateParts(period.today);
    const current = school && m < 8 ? y - 1 : y;

    return (
        <div className="flex flex-wrap items-center gap-2">
            <ToggleGroup
                label="Zeitraum"
                options={[
                    { value: 'schuljahr', label: 'Schuljahr' },
                    { value: 'kalender', label: 'Kalenderjahr' },
                ]}
                value={period.basis}
                onChange={(basis) => onChange({ basis })}
            />
            <Button
                variant="outline"
                onClick={() => onChange({ jahr: current })}
                disabled={period.year === current}
            >
                Aktuell
            </Button>
            <div className="flex items-center gap-2">
                <IconButton
                    label="Vorheriges Jahr"
                    icon={<ChevronLeft />}
                    onClick={() => onChange({ jahr: period.year - 1 })}
                />
                <h2
                    aria-live="polite"
                    className="min-w-36 text-center font-semibold tabular-nums"
                >
                    {label}
                </h2>
                <IconButton
                    label="Nächstes Jahr"
                    icon={<ChevronRight />}
                    onClick={() => onChange({ jahr: period.year + 1 })}
                />
            </div>
        </div>
    );
}

/** Termine und Fristen in der Form des Bausteins; Erledigtes trägt ein Häkchen, Überfälliges ein Ausrufezeichen. */
function calendarEvents(
    items: Item[],
    events: Record<string, EventInfo>,
    catalogs: Catalogs,
    deadlines: Deadline[],
): CalendarEvent[] {
    const colors = new Map(catalogs.areas.map((area) => [area.id, area.color]));
    const list: CalendarEvent[] = items.flatMap((item) => {
        const event = events[item.event_id];
        const sign =
            item.status === 'done'
                ? '✓ '
                : item.status === 'overdue'
                  ? '! '
                  : '';

        return event
            ? [
                  {
                      id: item.key,
                      title: sign + event.title,
                      date: item.starts_on,
                      endDate:
                          item.ends_on === item.starts_on
                              ? undefined
                              : item.ends_on,
                      start: event.starts_at ?? undefined,
                      end: event.ends_at ?? undefined,
                      location: event.location ?? undefined,
                      color: colors.get(event.area_id),
                  },
              ]
            : [];
    });
    for (const deadline of deadlines) {
        list.push({
            id: `frist:${deadline.id}`,
            title: `Frist ${moduleName(deadline.module)}: ${deadline.title}`,
            date: deadline.due_on,
            color: 'slate',
        });
    }

    return list;
}

function Months({
    items,
    events,
    catalogs,
}: {
    items: Item[];
    events: Record<string, EventInfo>;
    catalogs: Catalogs;
}) {
    const months = Map.groupBy(items, (item) => monthText(item.starts_on));

    return [...months].map(([month, list]) => (
        <section key={month} aria-label={month} className="flex flex-col gap-3">
            <h2 className="text-lg font-semibold">
                {month}{' '}
                <span className="text-base font-normal text-muted-foreground">
                    ({list.length})
                </span>
            </h2>
            <EventList
                items={list}
                events={events}
                areas={catalogs.areas}
                label={`Termine ${month}`}
            />
        </section>
    ));
}

function Quarters({
    period,
    items,
    events,
    catalogs,
}: {
    period: Period;
    items: Item[];
    events: Record<string, EventInfo>;
    catalogs: Catalogs;
}) {
    const quarters: { key: string; title: string; months: string }[] = [];
    for (let day = period.from; day <= period.until; day = addMonths(day, 1)) {
        const { key, title, months } = quarterOf(day);
        if (quarters.at(-1)?.key !== key) {
            quarters.push({ key, title, months });
        }
    }

    return (
        <div className="grid gap-4 xl:grid-cols-2">
            {quarters.map((quarter) => {
                const list = items.filter(
                    (item) =>
                        quarterOf(
                            item.starts_on < period.from
                                ? period.from
                                : item.starts_on,
                        ).key === quarter.key,
                );

                return (
                    <Card key={quarter.key} aria-label={quarter.title}>
                        <CardHeader
                            title={quarter.title}
                            description={`${quarter.months} · ${count(list.length, 'Termin', 'Termine')}`}
                        />
                        <CardContent>
                            {list.length > 0 ? (
                                <EventList
                                    items={list}
                                    events={events}
                                    areas={catalogs.areas}
                                    label={quarter.title}
                                />
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Nichts geplant.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                );
            })}
        </div>
    );
}

const QUARTER_MONTHS = [
    'Januar–März',
    'April–Juni',
    'Juli–September',
    'Oktober–Dezember',
];

function quarterOf(day: string): {
    key: string;
    title: string;
    months: string;
} {
    const { y, m } = dateParts(day);
    const quarter = Math.ceil(m / 3);

    return {
        key: `${y}-${quarter}`,
        title: `${quarter}. Quartal ${y}`,
        months: QUARTER_MONTHS[quarter - 1] ?? '',
    };
}
