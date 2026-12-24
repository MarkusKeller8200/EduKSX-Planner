import { Link } from '@inertiajs/react';
import { cn, ValueBadge } from '@eduksx/ui';
import { ClipboardList, MapPin, Repeat, Workflow } from '@eduksx/ui/lucide';
import CompleteButton from '@/components/complete-button';
import RoleList from '@/components/role-list';
import StatusBadge from '@/components/status-badge';
import { rangeText, timeText, weekText } from '@/lib/dates';
import { FOCUS_RING } from '@/lib/focus';
import type { CatalogEntry, EventInfo, Item } from '@/types/calendar';

/** Vorkommen als Liste: Datum links, Termin mit Regel und Zuständigen, rechts Zustand und «Erledigt». */
export default function EventList({
    items,
    events,
    areas,
    label,
}: {
    items: Item[];
    events: Record<string, EventInfo>;
    areas: CatalogEntry[];
    label: string;
}) {
    const byId = new Map(areas.map((area) => [area.id, area]));

    return (
        <ul
            aria-label={label}
            className="@container divide-y divide-border rounded-lg border border-border bg-card"
        >
            {items.map((item) => {
                const event = events[item.event_id];
                if (!event) {
                    return null;
                }
                const area = byId.get(event.area_id);
                // Der Bezug steht schon in der Regel; neu ist nur eine Verschiebung.
                const shift = item.note
                    ?.split(' · ')
                    .find((part) => part.startsWith('verschoben'));

                return (
                    <li
                        key={item.key}
                        className="grid gap-x-4 gap-y-2 px-4 py-3 @xl:grid-cols-[10.5rem_1fr_auto]"
                    >
                        <div className="text-sm tabular-nums">
                            <p className="font-medium">
                                {rangeText(item.starts_on, item.ends_on)}
                            </p>
                            <p className="text-muted-foreground">
                                {[
                                    weekText(item.starts_on),
                                    timeText(event.starts_at, event.ends_at),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        <div className="flex min-w-0 flex-col gap-1">
                            <Link
                                href={`/termine/${event.id}`}
                                className={cn(
                                    'w-fit font-medium wrap-anywhere underline-offset-4 hover:underline',
                                    FOCUS_RING,
                                    item.status === 'done' &&
                                        'text-muted-foreground line-through',
                                )}
                            >
                                {event.title}
                            </Link>
                            <p className="text-sm text-muted-foreground">
                                {event.rule}
                                {shift ? ` · ${shift}` : null}
                            </p>
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                                {area ? (
                                    <ValueBadge color={area.color} dot>
                                        {area.name}
                                    </ValueBadge>
                                ) : null}
                                <RoleList roles={event.roles} />
                                {item.series_count > 1 ? (
                                    <span className="inline-flex items-center gap-1">
                                        <Repeat
                                            aria-hidden
                                            className="size-3.5"
                                        />
                                        {item.series_count}-mal im Zeitraum
                                    </span>
                                ) : null}
                                {event.tasks > 0 ? (
                                    <span className="inline-flex items-center gap-1">
                                        <ClipboardList
                                            aria-hidden
                                            className="size-3.5"
                                        />
                                        {item.tasks_done.length} von{' '}
                                        {event.tasks} Teilaufgaben
                                    </span>
                                ) : null}
                                {event.location ? (
                                    <span className="inline-flex items-center gap-1">
                                        <MapPin
                                            aria-hidden
                                            className="size-3.5"
                                        />
                                        {event.location}
                                    </span>
                                ) : null}
                                {event.participants.length > 0 ? (
                                    <span>{event.participants.join(', ')}</span>
                                ) : null}
                                {event.flow ? (
                                    <span className="inline-flex items-center gap-1">
                                        <Workflow
                                            aria-hidden
                                            className="size-3.5"
                                        />
                                        Ablauf {event.flow}
                                    </span>
                                ) : null}
                            </div>
                        </div>
                        <div className="flex items-center gap-2 @xl:flex-col @xl:items-end">
                            <StatusBadge status={item.status} />
                            {item.series_count > 1 ? null : (
                                <CompleteButton
                                    item={item}
                                    title={event.title}
                                />
                            )}
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
