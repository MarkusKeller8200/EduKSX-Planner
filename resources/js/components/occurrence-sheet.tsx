import { Link } from '@inertiajs/react';
import { buttonClasses, Sheet, ValueBadge } from '@eduksx/ui';
import type { ReactNode } from 'react';
import CompleteButton from '@/components/complete-button';
import { participationText } from '@/components/role-list';
import StatusBadge from '@/components/status-badge';
import { formatDayShort } from '@eduksx/ui';
import { rangeText, timeText, weekText } from '@/lib/dates';
import type { CatalogEntry, EventInfo, Item } from '@/types/calendar';

/** Einzelheiten eines Vorkommens, ohne den Kalender zu verlassen. */
export default function OccurrenceSheet({
    item,
    event,
    area,
    onClose,
}: {
    item: Item | null;
    event?: EventInfo;
    area?: CatalogEntry;
    onClose: () => void;
}) {
    const open = item !== null && event !== undefined;

    return (
        <Sheet
            open={open}
            onOpenChange={(next) => (next ? undefined : onClose())}
            title={event?.title ?? ''}
            footer={
                open ? (
                    <>
                        {item.series_count > 1 ? null : (
                            <CompleteButton item={item} title={event.title} />
                        )}
                        <Link
                            href={`/termine/${event.id}`}
                            className={buttonClasses()}
                        >
                            Termin öffnen
                        </Link>
                    </>
                ) : null
            }
        >
            {open ? (
                <div className="flex flex-col gap-4 text-sm">
                    <div className="flex flex-wrap gap-2">
                        <StatusBadge status={item.status} />
                        {area ? (
                            <ValueBadge color={area.color} dot>
                                {area.name}
                            </ValueBadge>
                        ) : null}
                    </div>
                    <dl className="grid grid-cols-[7rem_1fr] gap-x-3 gap-y-2">
                        <Row
                            label={
                                item.series_count > 1 ? 'Nächstes Mal' : 'Wann'
                            }
                        >
                            {rangeText(item.starts_on, item.ends_on)} ·{' '}
                            {weekText(item.starts_on)}
                        </Row>
                        {event.starts_at ? (
                            <Row label="Zeit">
                                {timeText(event.starts_at, event.ends_at)}
                            </Row>
                        ) : null}
                        <Row label="Regel">{event.rule}</Row>
                        {item.starts_on !== item.planned_on && item.note ? (
                            <Row label="Hinweis">{item.note}</Row>
                        ) : null}
                        {item.series_count > 1 ? (
                            <Row label="Im Zeitraum">
                                {item.series_count}-mal
                            </Row>
                        ) : null}
                        {event.location ? (
                            <Row label="Ort">{event.location}</Row>
                        ) : null}
                        {event.participants.length > 0 ? (
                            <Row label="Teilnehmende">
                                {event.participants.join(', ')}
                            </Row>
                        ) : null}
                        {event.roles.length > 0 ? (
                            <Row label="Zuständig">
                                <ul>
                                    {event.roles.map((role) => (
                                        <li key={role.code}>
                                            {role.name} (
                                            {participationText(role.letters)})
                                        </li>
                                    ))}
                                </ul>
                            </Row>
                        ) : null}
                        {event.tasks > 0 ? (
                            <Row label="Teilaufgaben">
                                {item.tasks_done.length} von {event.tasks}{' '}
                                erledigt
                            </Row>
                        ) : null}
                        {event.source ? (
                            <Row label="Quelle">{event.source}</Row>
                        ) : null}
                        {event.flow ? (
                            <Row label="Ablauf">{event.flow}</Row>
                        ) : null}
                        {item.completed_on ? (
                            <Row label="Erledigt am">
                                {formatDayShort(item.completed_on)}
                            </Row>
                        ) : null}
                    </dl>
                </div>
            ) : null}
        </Sheet>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <>
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="min-w-0 wrap-anywhere">{children}</dd>
        </>
    );
}
