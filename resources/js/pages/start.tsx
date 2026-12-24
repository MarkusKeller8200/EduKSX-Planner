import { Link, usePage } from '@inertiajs/react';
import {
    buttonClasses,
    Card,
    CardContent,
    EmptyState,
    formatDayLong,
    Metric,
} from '@eduksx/ui';
import { CalendarPlus } from '@eduksx/ui/lucide';
import DeadlineList from '@/components/deadline-list';
import EventList from '@/components/event-list';
import AppLayout from '@/layouts/app-layout';
import { count, rangeText } from '@/lib/dates';
import type {
    CatalogEntry,
    Deadline,
    EventInfo,
    Item,
    Mark,
} from '@/types/calendar';
import type { SharedProps } from '@/types/shared';

/** Übersicht: was überfällig ist, was heute läuft und was demnächst kommt. */
export default function Start({
    today,
    days,
    items,
    events,
    areas,
    deadlines,
    overdue,
    next_break: nextBreak,
    reason_today: reasonToday,
    school_year: schoolYear,
    has_events: hasEvents,
}: {
    today: string;
    days: number;
    items: Item[];
    events: Record<string, EventInfo>;
    areas: CatalogEntry[];
    deadlines: Deadline[];
    overdue: number;
    next_break: Mark | null;
    reason_today: string | null;
    school_year: { name: string; ends_on: string; days_left: number } | null;
    has_events: boolean;
}) {
    const can = usePage<SharedProps>().props.auth?.can ?? {};
    const groups: [string, string, Item[]][] = [
        [
            'ueberfaellig',
            'Überfällig',
            items.filter((item) => item.status === 'overdue'),
        ],
        [
            'heute',
            'Läuft gerade',
            items.filter((item) => item.status === 'current'),
        ],
        [
            'demnaechst',
            `In den nächsten ${days} Tagen`,
            items.filter(
                (item) => item.status === 'soon' || item.status === 'planned',
            ),
        ],
    ];

    return (
        <AppLayout
            title="Übersicht"
            description={`${formatDayLong(today)}${reasonToday ? ` · ${reasonToday}` : ''}`}
            actions={
                can['calendar.write'] ? (
                    <Link href="/termine/neu" className={buttonClasses()}>
                        <CalendarPlus aria-hidden className="size-4" />
                        Neuer Termin
                    </Link>
                ) : null
            }
        >
            <div className="grid gap-4 sm:grid-cols-3">
                <Metric label="Überfällig" value={overdue} />
                <Metric
                    label={
                        nextBreak
                            ? nextBreak.start <= today
                                ? 'Jetzt Ferien'
                                : 'Nächste Ferien'
                            : 'Nächste Ferien'
                    }
                    value={
                        nextBreak ? (
                            <Small
                                title={nextBreak.label}
                                text={rangeText(nextBreak.start, nextBreak.end)}
                            />
                        ) : (
                            '–'
                        )
                    }
                />
                <Metric
                    label={
                        schoolYear
                            ? `Schuljahr ${schoolYear.name}`
                            : 'Schuljahr'
                    }
                    value={
                        schoolYear ? (
                            <Small
                                title={`noch ${count(schoolYear.days_left, 'Schultag', 'Schultage')}`}
                                text={`bis ${rangeText(schoolYear.ends_on, schoolYear.ends_on)}`}
                            />
                        ) : (
                            '–'
                        )
                    }
                />
            </div>

            {schoolYear === null ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            title="Noch kein Schuljahr erfasst"
                            description="Ferien, Semester und viele Zeitregeln brauchen ein Schuljahr."
                            action={
                                can['school_years.write'] ? (
                                    <Link
                                        href="/schuljahre/neu"
                                        className={buttonClasses({
                                            variant: 'outline',
                                        })}
                                    >
                                        Schuljahr erfassen
                                    </Link>
                                ) : null
                            }
                        />
                    </CardContent>
                </Card>
            ) : null}

            {groups.map(([id, title, list]) =>
                list.length > 0 ? (
                    <section
                        key={id}
                        aria-labelledby={id}
                        className="flex flex-col gap-3"
                    >
                        <h2 id={id} className="text-lg font-semibold">
                            {title}{' '}
                            <span className="text-base font-normal text-muted-foreground">
                                ({list.length})
                            </span>
                        </h2>
                        <EventList
                            items={list}
                            events={events}
                            areas={areas}
                            label={title}
                        />
                    </section>
                ) : null,
            )}

            {items.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            title={
                                hasEvents
                                    ? `In den nächsten ${days} Tagen steht nichts an`
                                    : 'Noch keine Termine'
                            }
                            description={
                                hasEvents
                                    ? 'Weiter entfernte Termine zeigt der Kalender.'
                                    : 'Ein Termin mit Zeitregel erscheint jedes Jahr von selbst am richtigen Tag.'
                            }
                            action={
                                <Link
                                    href="/kalender"
                                    className={buttonClasses({
                                        variant: 'outline',
                                    })}
                                >
                                    Zum Kalender
                                </Link>
                            }
                        />
                    </CardContent>
                </Card>
            ) : null}

            {deadlines.length > 0 ? (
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
        </AppLayout>
    );
}

function Small({ title, text }: { title: string; text: string }) {
    return (
        <span className="flex flex-col text-lg leading-snug">
            {title}
            <span className="text-sm font-normal text-muted-foreground">
                {text}
            </span>
        </span>
    );
}
