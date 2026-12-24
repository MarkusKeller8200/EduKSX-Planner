import { Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    Checkbox,
    DeleteButton,
    EmptyState,
    formatDateTime,
    ValueBadge,
} from '@eduksx/ui';
import { Copy, ExternalLink, Pencil } from '@eduksx/ui/lucide';
import { useState } from 'react';
import type { ReactNode } from 'react';
import CompleteButton from '@/components/complete-button';
import DeadlineList from '@/components/deadline-list';
import { participationText } from '@/components/role-list';
import StatusBadge from '@/components/status-badge';
import AppLayout from '@/layouts/app-layout';
import { complete } from '@/lib/complete';
import { rangeText, timeText, weekText } from '@/lib/dates';
import type { Deadline, EventInfo, Item } from '@/types/calendar';
import type { ValueColor } from '@eduksx/ui';
import type { SharedProps } from '@/types/shared';

type EventDetail = EventInfo & {
    type_label: string;
    area: { name: string; color: ValueColor };
    holiday_rule: string | null;
    note: string | null;
    task_list: { id: string; title: string }[];
    participant_list: { type: string; label: string }[];
    updated_at: string | null;
    updated_by: string | null;
};

export default function EventShow({
    event,
    items,
    today,
    series,
    flow_url: flowUrl,
    deadlines,
}: {
    event: EventDetail;
    items: Item[];
    today: string;
    series: boolean;
    flow_url: string | null;
    deadlines: Deadline[];
}) {
    const can = usePage<SharedProps>().props.auth?.can ?? {};
    // vergangene Vorkommen (ausser überfälligen) nach unten, damit das nächste zuoberst steht
    const upcoming = items.filter(
        (item) => item.ends_on >= today || item.status === 'overdue',
    );
    const past = items.filter((item) => !upcoming.includes(item)).toReversed();

    return (
        <AppLayout
            title={event.title}
            optimized
            description={`${event.type_label} · ${event.rule}`}
            actions={
                can['calendar.write'] ? (
                    <>
                        <Link
                            href={`/termine/neu?vorlage=${event.id}`}
                            className={buttonClasses({ variant: 'outline' })}
                        >
                            <Copy aria-hidden className="size-4" />
                            Kopieren
                        </Link>
                        <DeleteButton
                            itemName={event.title}
                            itemKind="Termin"
                            consequence="Alle Vorkommen verschwinden aus dem Kalender. Der Termin bleibt 30 Tage im Papierkorb."
                            onDelete={() =>
                                router.delete(`/termine/${event.id}`)
                            }
                        />
                        <Link
                            href={`/termine/${event.id}/bearbeiten`}
                            className={buttonClasses()}
                        >
                            <Pencil aria-hidden className="size-4" />
                            Bearbeiten
                        </Link>
                    </>
                ) : null
            }
        >
            <Card>
                <CardHeader title="Angaben" />
                <CardContent>
                    <dl className="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-[10rem_1fr]">
                        <Row label="Bereich">
                            <ValueBadge color={event.area.color} dot>
                                {event.area.name}
                            </ValueBadge>
                        </Row>
                        <Row label="Regel">{event.rule}</Row>
                        {event.holiday_rule ? (
                            <Row label="Fällt es in die Ferien">
                                {event.holiday_rule}
                            </Row>
                        ) : null}
                        {event.starts_at ? (
                            <Row label="Zeit">
                                {timeText(event.starts_at, event.ends_at)}
                            </Row>
                        ) : null}
                        {event.location ? (
                            <Row label="Ort">{event.location}</Row>
                        ) : null}
                        {event.roles.length > 0 ? (
                            <Row label="Zuständig">
                                <ul>
                                    {event.roles.map((role) => (
                                        <li key={role.code}>
                                            {role.name}:{' '}
                                            {participationText(role.letters)}
                                        </li>
                                    ))}
                                </ul>
                            </Row>
                        ) : null}
                        {event.participant_list.length > 0 ? (
                            <Row label="Teilnehmende">
                                {event.participant_list
                                    .map((entry) =>
                                        entry.type === entry.label
                                            ? entry.label
                                            : `${entry.type} ${entry.label}`,
                                    )
                                    .join(', ')}
                            </Row>
                        ) : null}
                        {event.source ? (
                            <Row label="Quelle">{event.source}</Row>
                        ) : null}
                        {event.flow ? (
                            <Row label="Ablauf">
                                {flowUrl ? (
                                    <a
                                        href={flowUrl}
                                        className="inline-flex items-center gap-1 underline underline-offset-4"
                                    >
                                        {event.flow}
                                        <ExternalLink
                                            aria-hidden
                                            className="size-3.5"
                                        />
                                    </a>
                                ) : (
                                    event.flow
                                )}
                            </Row>
                        ) : null}
                        {event.note ? (
                            <Row label="Notiz">
                                <p className="whitespace-pre-line">
                                    {event.note}
                                </p>
                            </Row>
                        ) : null}
                    </dl>
                </CardContent>
            </Card>

            <section
                aria-labelledby="vorkommen"
                className="flex flex-col gap-3"
            >
                <h2 id="vorkommen" className="text-lg font-semibold">
                    {series ? 'In den nächsten Wochen' : 'Wann'}
                </h2>
                {upcoming.length === 0 ? (
                    <Card>
                        <CardContent>
                            <EmptyState
                                title="Kein kommendes Datum"
                                description="Der Termin ist vorbei, oder das passende Schuljahr mit Ferien und Semestern ist noch nicht erfasst."
                            />
                        </CardContent>
                    </Card>
                ) : (
                    <Occurrences items={upcoming} event={event} />
                )}
            </section>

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

            {past.length > 0 ? (
                <section
                    aria-labelledby="vorbei"
                    className="flex flex-col gap-3"
                >
                    <h2 id="vorbei" className="text-lg font-semibold">
                        Bisher
                    </h2>
                    <Occurrences items={past} event={event} />
                </section>
            ) : null}

            {event.updated_at ? (
                <p className="text-sm text-muted-foreground">
                    Zuletzt geändert am {formatDateTime(event.updated_at)}
                    {event.updated_by ? ` durch ${event.updated_by}` : ''}
                </p>
            ) : null}
        </AppLayout>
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

function Occurrences({ items, event }: { items: Item[]; event: EventDetail }) {
    const { auth, errors } = usePage<SharedProps>().props;
    const can = auth?.can['completions.write'] === true;
    const [busy, setBusy] = useState<string | null>(null);

    return (
        <>
            {errors['occurrence_on'] ? (
                <Alert variant="destructive" announce>
                    {errors['occurrence_on']}
                </Alert>
            ) : null}
            <ul className="divide-y divide-border rounded-lg border border-border bg-card">
                {items.map((item) => (
                    <li
                        key={item.key}
                        className="flex flex-col gap-3 px-4 py-3"
                    >
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <div className="min-w-0 flex-1 text-sm">
                                <p className="font-medium tabular-nums">
                                    {rangeText(item.starts_on, item.ends_on)}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        · {weekText(item.starts_on)}
                                    </span>
                                </p>
                                {item.note ? (
                                    <p className="text-muted-foreground">
                                        {item.note}
                                    </p>
                                ) : null}
                                {item.starts_on !== item.planned_on &&
                                !item.note ? (
                                    <p className="text-muted-foreground">
                                        verschoben vom{' '}
                                        {rangeText(
                                            item.planned_on,
                                            item.planned_on,
                                        )}
                                    </p>
                                ) : null}
                                {item.completed_on ? (
                                    <p className="text-muted-foreground">
                                        erledigt am{' '}
                                        {rangeText(
                                            item.completed_on,
                                            item.completed_on,
                                        )}
                                    </p>
                                ) : null}
                            </div>
                            <StatusBadge status={item.status} />
                            <CompleteButton item={item} title={event.title} />
                        </div>
                        {event.task_list.length > 0 &&
                        item.status !== 'past' ? (
                            <fieldset className="flex flex-col gap-1.5">
                                <legend className="mb-1 text-sm text-muted-foreground">
                                    Teilaufgaben: {item.tasks_done.length} von{' '}
                                    {event.task_list.length} erledigt
                                </legend>
                                {event.task_list.map((task) => {
                                    const key = `${item.key}|${task.id}`;

                                    return (
                                        <Checkbox
                                            key={task.id}
                                            label={task.title}
                                            checked={item.tasks_done.includes(
                                                task.id,
                                            )}
                                            disabled={!can || busy === key}
                                            onChange={(change) => {
                                                setBusy(key);
                                                void complete(
                                                    event.id,
                                                    item.planned_on,
                                                    change.target.checked,
                                                    task.id,
                                                ).then(() => setBusy(null));
                                            }}
                                        />
                                    );
                                })}
                            </fieldset>
                        ) : null}
                    </li>
                ))}
            </ul>
        </>
    );
}
