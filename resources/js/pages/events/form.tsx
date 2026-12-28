import { router, useForm } from '@inertiajs/react';
import {
    Button,
    Checkbox,
    cn,
    ErrorSummary,
    Field,
    FieldError,
    FieldGroup,
    FormActions,
    IconButton,
    Input,
    NativeSelect,
    Textarea,
    useUnsavedChanges,
} from '@eduksx/ui';
import { ArrowDown, ArrowUp, Plus, Trash2 } from '@eduksx/ui/lucide';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { PARTICIPATION } from '@/components/role-list';
import RuleFields, { NumberField } from '@/components/rule-fields';
import type { RuleOption } from '@/components/rule-fields';
import RulePreview from '@/components/rule-preview';
import AppLayout from '@/layouts/app-layout';
import { fieldId, formErrors } from '@/lib/form-errors';
import type { Catalogs, TimeRule } from '@/types/calendar';

type Data = {
    event_type: string;
    title: string | null;
    calendar_area_id: string | null;
    calendar_source_id: string | null;
    time_rule: TimeRule;
    only_year: number | null;
    every_years: number | null;
    cycle_start_year: number | null;
    holiday_rule: string | null;
    starts_at: string | null;
    ends_at: string | null;
    location: string | null;
    flow_template_code: string | null;
    note: string | null;
    roles: { calendar_role_id: string; participation: string[] }[];
    tasks: { id: string | null; title: string }[];
    participants: {
        participant_type: string;
        platform_id: string | null;
        label: string;
    }[];
    lock_version?: number;
};

const YEARLY = ['date', 'range', 'week', 'quarter'];
const DAILY = ['daily', 'weekdays', 'weekend', 'workdays', 'school_days'];

export default function EventForm({
    event,
    data: initial,
    catalogs,
    types,
    participant_types: participantTypes,
    rule_types: ruleTypes,
    anchors,
}: {
    event: { id: string; title: string; lock_version: number } | null;
    data: Data;
    catalogs: Catalogs;
    types: Record<string, string>;
    participant_types: Record<string, string>;
    rule_types: RuleOption[];
    anchors: RuleOption[];
}) {
    const form = useForm<Data>({
        ...initial,
        ...(event ? { lock_version: event.lock_version } : {}),
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const [attempt, setAttempt] = useState(0);
    useUnsavedChanges(form.isDirty && !form.processing);
    const title = event ? 'Termin bearbeiten' : 'Neuer Termin';
    const yearly = YEARLY.includes(data.time_rule.type);
    const cycle =
        data.only_year !== null
            ? 'once'
            : data.every_years !== null
              ? 'cycle'
              : 'yearly';
    const thisYear = new Date().getFullYear();

    const changeRule = (rule: TimeRule): void => {
        const stays = YEARLY.includes(rule.type);
        setData({
            ...data,
            time_rule: rule,
            only_year: stays ? data.only_year : null,
            every_years: stays ? data.every_years : null,
            cycle_start_year: stays ? data.cycle_start_year : null,
            holiday_rule:
                DAILY.includes(rule.type) && data.holiday_rule !== 'skip'
                    ? null
                    : data.holiday_rule,
        });
    };
    const changeCycle = (value: string): void =>
        setData({
            ...data,
            only_year: value === 'once' ? thisYear : null,
            every_years: value === 'cycle' ? 2 : null,
            cycle_start_year: value === 'cycle' ? thisYear : null,
        });
    const submit = (submitEvent: FormEvent): void => {
        submitEvent.preventDefault();
        const options = {
            preserveScroll: true,
            onError: () => setAttempt((n) => n + 1),
        };
        if (event) {
            form.put(`/termine/${event.id}`, options);
        } else {
            form.post('/termine', options);
        }
    };
    const text = (
        key: 'title' | 'location' | 'flow_template_code' | 'note',
    ) => ({
        value: data[key] ?? '',
        onChange: (change: { target: { value: string } }) =>
            setData(key, change.target.value),
    });

    return (
        <AppLayout title={title} description={event?.title} optimized>
            <form onSubmit={submit} noValidate className="flex flex-col gap-8">
                <ErrorSummary errors={formErrors(errors)} attempt={attempt} />

                <FieldGroup title="Was">
                    <Field
                        id="title"
                        label="Titel"
                        error={errors['title']}
                        required
                    >
                        <Input
                            {...text('title')}
                            maxLength={200}
                            autoFocus={event === null}
                        />
                    </Field>
                    <div className="grid items-start gap-4 sm:grid-cols-2">
                        <Field
                            id="event_type"
                            label="Art"
                            error={errors['event_type']}
                            hint="Nur Aufgaben und Fristen werden überfällig."
                            required
                        >
                            <NativeSelect
                                value={data.event_type}
                                onChange={(change) =>
                                    setData('event_type', change.target.value)
                                }
                            >
                                {Object.entries(types).map(([value, label]) => (
                                    <option key={value} value={value}>
                                        {label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            id="calendar_area_id"
                            label="Bereich"
                            error={errors['calendar_area_id']}
                            hint="Zeile in der Zeitleiste"
                            required
                        >
                            <NativeSelect
                                value={data.calendar_area_id ?? ''}
                                placeholder="Bitte wählen"
                                onChange={(change) =>
                                    setData(
                                        'calendar_area_id',
                                        change.target.value || null,
                                    )
                                }
                            >
                                {catalogs.areas.map((area) => (
                                    <option key={area.id} value={area.id}>
                                        {area.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    </div>
                </FieldGroup>

                <FieldGroup
                    title="Wann"
                    description="Die Regel gilt jedes Jahr neu; Feiertage und Ferien rechnet das Programm ein."
                >
                    <RuleFields
                        rule={data.time_rule}
                        types={ruleTypes}
                        anchors={anchors}
                        error={errors['time_rule']}
                        onChange={changeRule}
                    />
                    {yearly ? (
                        <div className="grid items-start gap-4 sm:grid-cols-3">
                            <Field label="In welchen Jahren">
                                <NativeSelect
                                    value={cycle}
                                    onChange={(change) =>
                                        changeCycle(change.target.value)
                                    }
                                >
                                    <option value="yearly">jedes Jahr</option>
                                    <option value="cycle">
                                        alle paar Jahre
                                    </option>
                                    <option value="once">
                                        nur in einem Jahr
                                    </option>
                                </NativeSelect>
                            </Field>
                            {cycle === 'once' ? (
                                <NumberField
                                    label="Jahr"
                                    min={2000}
                                    max={2100}
                                    value={data.only_year}
                                    error={errors['only_year']}
                                    onChange={(value) =>
                                        setData('only_year', value ?? null)
                                    }
                                />
                            ) : null}
                            {cycle === 'cycle' ? (
                                <>
                                    <NumberField
                                        label="Alle … Jahre"
                                        min={2}
                                        max={20}
                                        value={data.every_years}
                                        error={errors['every_years']}
                                        onChange={(value) =>
                                            setData(
                                                'every_years',
                                                value ?? null,
                                            )
                                        }
                                    />
                                    <NumberField
                                        label="Erstes Jahr"
                                        min={2000}
                                        max={2100}
                                        value={data.cycle_start_year}
                                        error={errors['cycle_start_year']}
                                        onChange={(value) =>
                                            setData(
                                                'cycle_start_year',
                                                value ?? null,
                                            )
                                        }
                                    />
                                </>
                            ) : null}
                        </div>
                    ) : null}
                    <Field
                        id="holiday_rule"
                        label="Fällt es in die Ferien oder auf einen freien Tag"
                        error={errors['holiday_rule']}
                    >
                        <NativeSelect
                            value={data.holiday_rule ?? ''}
                            onChange={(change) =>
                                setData(
                                    'holiday_rule',
                                    change.target.value || null,
                                )
                            }
                        >
                            <option value="">Datum beibehalten</option>
                            {DAILY.includes(data.time_rule.type) ? null : (
                                <>
                                    <option value="before">
                                        auf den letzten Schultag davor legen
                                    </option>
                                    <option value="after">
                                        auf den ersten Schultag danach legen
                                    </option>
                                </>
                            )}
                            <option value="skip">auslassen</option>
                        </NativeSelect>
                    </Field>
                    <RulePreview
                        input={{
                            time_rule: data.time_rule,
                            only_year: data.only_year,
                            every_years: data.every_years,
                            cycle_start_year: data.cycle_start_year,
                            holiday_rule: data.holiday_rule,
                        }}
                    />
                    <div className="grid items-start gap-4 sm:grid-cols-3">
                        <Field
                            id="starts_at"
                            label="Beginn"
                            hint="leer: ganztägig"
                            error={errors['starts_at']}
                        >
                            <Input
                                type="time"
                                value={data.starts_at ?? ''}
                                onChange={(change) =>
                                    setData(
                                        'starts_at',
                                        change.target.value || null,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            id="ends_at"
                            label="Ende"
                            hint="freiwillig"
                            error={errors['ends_at']}
                        >
                            <Input
                                type="time"
                                value={data.ends_at ?? ''}
                                onChange={(change) =>
                                    setData(
                                        'ends_at',
                                        change.target.value || null,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            id="location"
                            label="Ort"
                            hint="freiwillig"
                            error={errors['location']}
                        >
                            <Input {...text('location')} maxLength={120} />
                        </Field>
                    </div>
                </FieldGroup>

                <Roles
                    data={data}
                    catalogs={catalogs}
                    errors={errors}
                    onChange={(roles) => setData('roles', roles)}
                />

                <FieldGroup
                    title="Teilaufgaben"
                    description="Checkliste, die bei jedem Vorkommen neu beginnt."
                >
                    {data.tasks.length > 0 ? (
                        <ol className="flex flex-col gap-2">
                            {data.tasks.map((task, index) => {
                                const name = `tasks.${index}.title`;
                                const change = (tasks: Data['tasks']): void =>
                                    setData('tasks', tasks);

                                return (
                                    // eslint-disable-next-line react/no-array-index-key -- neue Einträge haben noch keine Kennung
                                    <li
                                        key={task.id ?? `neu-${index}`}
                                        className="flex items-start gap-1"
                                    >
                                        <div className="flex-1">
                                            <Input
                                                id={fieldId(name)}
                                                aria-label={`Teilaufgabe ${index + 1}`}
                                                aria-invalid={
                                                    errors[name]
                                                        ? true
                                                        : undefined
                                                }
                                                aria-describedby={
                                                    errors[name]
                                                        ? `${fieldId(name)}-fehler`
                                                        : undefined
                                                }
                                                value={task.title}
                                                maxLength={200}
                                                onChange={(input) =>
                                                    change(
                                                        data.tasks.map(
                                                            (entry, i) =>
                                                                i === index
                                                                    ? {
                                                                          ...entry,
                                                                          title: input
                                                                              .target
                                                                              .value,
                                                                      }
                                                                    : entry,
                                                        ),
                                                    )
                                                }
                                            />
                                            {errors[name] ? (
                                                <FieldError
                                                    id={`${fieldId(name)}-fehler`}
                                                >
                                                    {errors[name]}
                                                </FieldError>
                                            ) : null}
                                        </div>
                                        <IconButton
                                            label={`Teilaufgabe ${index + 1} nach oben`}
                                            icon={<ArrowUp />}
                                            disabled={index === 0}
                                            onClick={() =>
                                                change(
                                                    swap(
                                                        data.tasks,
                                                        index,
                                                        index - 1,
                                                    ),
                                                )
                                            }
                                        />
                                        <IconButton
                                            label={`Teilaufgabe ${index + 1} nach unten`}
                                            icon={<ArrowDown />}
                                            disabled={
                                                index === data.tasks.length - 1
                                            }
                                            onClick={() =>
                                                change(
                                                    swap(
                                                        data.tasks,
                                                        index,
                                                        index + 1,
                                                    ),
                                                )
                                            }
                                        />
                                        <IconButton
                                            label={`Teilaufgabe ${index + 1} entfernen`}
                                            icon={<Trash2 />}
                                            onClick={() =>
                                                change(
                                                    data.tasks.filter(
                                                        (_, i) => i !== index,
                                                    ),
                                                )
                                            }
                                        />
                                    </li>
                                );
                            })}
                        </ol>
                    ) : null}
                    <Button
                        variant="outline"
                        className="w-fit"
                        icon={<Plus aria-hidden />}
                        onClick={() =>
                            setData('tasks', [
                                ...data.tasks,
                                { id: null, title: '' },
                            ])
                        }
                    >
                        Teilaufgabe hinzufügen
                    </Button>
                </FieldGroup>

                <FieldGroup
                    title="Teilnehmende"
                    description="Klassen, Stufen oder Teams, zum Beispiel für ein Lager. Keine einzelnen Personen."
                >
                    {data.participants.map((participant, index) => {
                        const name = `participants.${index}.label`;
                        const change = (
                            changes: Partial<Data['participants'][number]>,
                        ): void =>
                            setData(
                                'participants',
                                data.participants.map((entry, i) =>
                                    i === index
                                        ? { ...entry, ...changes }
                                        : entry,
                                ),
                            );

                        return (
                            // eslint-disable-next-line react/no-array-index-key -- Einträge haben keine Kennung
                            <div key={index} className="flex items-start gap-2">
                                <NativeSelect
                                    aria-label={`Teilnehmende ${index + 1}: Art`}
                                    className="w-32"
                                    value={participant.participant_type}
                                    onChange={(input) =>
                                        change({
                                            participant_type:
                                                input.target.value,
                                            ...(input.target.value ===
                                            'everyone'
                                                ? { label: 'ganze Schule' }
                                                : {}),
                                        })
                                    }
                                >
                                    {Object.entries(participantTypes).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                                <div className="flex-1">
                                    <Input
                                        id={fieldId(name)}
                                        aria-label={`Teilnehmende ${index + 1}: Bezeichnung`}
                                        aria-invalid={
                                            errors[name] ? true : undefined
                                        }
                                        aria-describedby={
                                            errors[name]
                                                ? `${fieldId(name)}-fehler`
                                                : undefined
                                        }
                                        placeholder="z. B. 2a oder 3. Sek"
                                        value={participant.label}
                                        maxLength={80}
                                        onChange={(input) =>
                                            change({
                                                label: input.target.value,
                                            })
                                        }
                                    />
                                    {errors[name] ? (
                                        <FieldError
                                            id={`${fieldId(name)}-fehler`}
                                        >
                                            {errors[name]}
                                        </FieldError>
                                    ) : null}
                                </div>
                                <IconButton
                                    label={`Teilnehmende ${index + 1} entfernen`}
                                    icon={<Trash2 />}
                                    onClick={() =>
                                        setData(
                                            'participants',
                                            data.participants.filter(
                                                (_, i) => i !== index,
                                            ),
                                        )
                                    }
                                />
                            </div>
                        );
                    })}
                    <Button
                        variant="outline"
                        className="w-fit"
                        icon={<Plus aria-hidden />}
                        onClick={() =>
                            setData('participants', [
                                ...data.participants,
                                {
                                    participant_type:
                                        Object.keys(participantTypes)[0] ??
                                        'class',
                                    platform_id: null,
                                    label: '',
                                },
                            ])
                        }
                    >
                        Teilnehmende hinzufügen
                    </Button>
                </FieldGroup>

                <FieldGroup title="Weitere Angaben">
                    <div className="grid items-start gap-4 sm:grid-cols-2">
                        <Field
                            id="calendar_source_id"
                            label="Quelle"
                            hint="woher der Termin kommt, z. B. Kanton oder Gemeinde"
                            error={errors['calendar_source_id']}
                        >
                            <NativeSelect
                                value={data.calendar_source_id ?? ''}
                                onChange={(change) =>
                                    setData(
                                        'calendar_source_id',
                                        change.target.value || null,
                                    )
                                }
                            >
                                <option value="">keine Angabe</option>
                                {catalogs.sources.map((source) => (
                                    <option key={source.id} value={source.id}>
                                        {source.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field
                            id="flow_template_code"
                            label="Ablaufvorlage"
                            hint="Code der Vorlage im Modul «flow»"
                            error={errors['flow_template_code']}
                        >
                            <Input
                                {...text('flow_template_code')}
                                maxLength={40}
                            />
                        </Field>
                    </div>
                    <Field
                        id="note"
                        label="Notiz"
                        hint="Keine Angaben zu einzelnen Personen."
                        error={errors['note']}
                    >
                        <Textarea {...text('note')} rows={4} maxLength={4000} />
                    </Field>
                </FieldGroup>

                <FormActions
                    sticky
                    // neu: Speichern bleibt möglich, die Vorgaben können schon stimmen
                    dirty={event ? form.isDirty : undefined}
                    saving={form.processing}
                    onCancel={() =>
                        router.visit(
                            event ? `/termine/${event.id}` : '/kalender',
                        )
                    }
                />
            </form>
        </AppLayout>
    );
}

/** Zuständige Rollen: ankreuzen, was die Rolle beim Termin tut (A, E, V, M). */
function Roles({
    data,
    catalogs,
    errors,
    onChange,
}: {
    data: Data;
    catalogs: Catalogs;
    errors: Record<string, string | undefined>;
    onChange: (roles: Data['roles']) => void;
}) {
    const of = (roleId: string): string[] =>
        data.roles.find((role) => role.calendar_role_id === roleId)
            ?.participation ?? [];
    const toggle = (roleId: string, letter: string, on: boolean): void => {
        const current = of(roleId);
        const next = Object.keys(PARTICIPATION).filter((key) =>
            key === letter ? on : current.includes(key),
        );
        const others = data.roles.filter(
            (role) => role.calendar_role_id !== roleId,
        );
        onChange(
            next.length > 0
                ? [...others, { calendar_role_id: roleId, participation: next }]
                : others,
        );
    };
    const error = Object.entries(errors).find(([key]) =>
        key.startsWith('roles'),
    )?.[1];

    return (
        <FieldGroup
            title="Zuständig"
            description="Rollen statt Namen: So bleibt der Kalender richtig, wenn Personen wechseln."
        >
            {error ? <FieldError>{error}</FieldError> : null}
            <ul className="divide-y divide-border rounded-md border border-border">
                {catalogs.roles.map((role) => (
                    <li
                        key={role.id}
                        className={cn(
                            'grid gap-x-4 gap-y-2 px-3 py-2 lg:grid-cols-[14rem_1fr]',
                            of(role.id).length > 0 && 'bg-muted',
                        )}
                    >
                        <span className="text-sm font-medium">
                            {role.name}{' '}
                            <span className="font-normal text-muted-foreground">
                                ({role.code})
                            </span>
                        </span>
                        <div
                            role="group"
                            aria-label={role.name}
                            className="flex flex-wrap gap-x-4 gap-y-1"
                        >
                            {Object.entries(PARTICIPATION).map(
                                ([letter, label]) => (
                                    <Checkbox
                                        key={letter}
                                        label={label}
                                        checked={of(role.id).includes(letter)}
                                        onChange={(change) =>
                                            toggle(
                                                role.id,
                                                letter,
                                                change.target.checked,
                                            )
                                        }
                                    />
                                ),
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </FieldGroup>
    );
}

function swap<T>(list: T[], a: number, b: number): T[] {
    const copy = [...list];
    const [first, second] = [copy[a], copy[b]];
    if (first !== undefined && second !== undefined) {
        copy[a] = second;
        copy[b] = first;
    }

    return copy;
}
