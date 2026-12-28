import { router, useForm } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    DatePicker,
    ErrorSummary,
    Field,
    FieldGroup,
    FormActions,
    IconButton,
    Input,
    NativeSelect,
    useUnsavedChanges,
} from '@eduksx/ui';
import { Plus, Trash2 } from '@eduksx/ui/lucide';
import { useState } from 'react';
import type { FormEvent } from 'react';
import AppLayout from '@/layouts/app-layout';
import { fieldId, formErrors } from '@/lib/form-errors';
import type {
    Holiday,
    SchoolYearData,
    SchoolYearDates,
} from '@/types/school-year';

export default function SchoolYearForm({
    year,
    data: initial,
    copied_from: copiedFrom,
    types,
    anchors,
}: {
    year: { id: string; name: string; lock_version: number } | null;
    data: SchoolYearData;
    copied_from: string | null;
    types: Record<string, string>;
    anchors: Record<string, string>;
}) {
    const form = useForm<SchoolYearData & { lock_version?: number }>({
        ...initial,
        ...(year ? { lock_version: year.lock_version } : {}),
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const [attempt, setAttempt] = useState(0);
    useUnsavedChanges(form.isDirty && !form.processing);

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onError: () => setAttempt((n) => n + 1),
        };
        if (year) {
            form.put(`/schuljahre/${year.id}`, options);
        } else {
            form.post('/schuljahre', options);
        }
    };
    const date = (
        key: keyof SchoolYearDates,
        label: string,
        hint?: string,
        required = false,
    ) => (
        <Field
            id={key}
            label={label}
            hint={hint}
            error={errors[key]}
            required={required}
        >
            <DatePicker
                value={data[key]}
                onChange={(value) => setData(key, value)}
            />
        </Field>
    );
    const change = (index: number, changes: Partial<Holiday>): void =>
        setData(
            'holidays',
            data.holidays.map((holiday, i) =>
                i === index ? { ...holiday, ...changes } : holiday,
            ),
        );

    return (
        <AppLayout
            title={
                year
                    ? `Schuljahr ${year.name} bearbeiten`
                    : 'Schuljahr erfassen'
            }
            optimized
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-8">
                <ErrorSummary errors={formErrors(errors)} attempt={attempt} />
                {copiedFrom ? (
                    <Alert variant="info">
                        Vorschlag aus dem Schuljahr {copiedFrom}, um 52 Wochen
                        verschoben. Bitte jedes Datum mit dem Ferienplan der
                        Gemeinde vergleichen und einzelne freie Tage ergänzen.
                    </Alert>
                ) : null}

                <FieldGroup title="Eckdaten">
                    <Field
                        id="name"
                        label="Bezeichnung"
                        hint="z. B. 2027/28"
                        error={errors['name']}
                        required
                        className="sm:max-w-60"
                    >
                        <Input
                            value={data.name}
                            maxLength={20}
                            onChange={(event) =>
                                setData('name', event.target.value)
                            }
                        />
                    </Field>
                    <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {date(
                            'starts_on',
                            'Schuljahresbeginn',
                            'erster Schultag',
                            true,
                        )}
                        {date(
                            'ends_on',
                            'Schuljahresende',
                            'letzter Schultag',
                            true,
                        )}
                        {date(
                            'changeover_on',
                            'Schuljahreswechsel',
                            'meist der 1. August',
                        )}
                        {date(
                            'first_semester_ends_on',
                            'Ende 1. Semester',
                            'letzter Schultag im Semester',
                        )}
                        {date(
                            'second_semester_starts_on',
                            'Beginn 2. Semester',
                            'erster Schultag im Semester',
                        )}
                    </div>
                </FieldGroup>

                <FieldGroup
                    title="Ferien und freie Tage"
                    description="Gesetzliche Feiertage im Kanton Zürich rechnet das Programm selbst. Hier gehören Ferien, Weiterbildungstage und freie Tage der Gemeinde hin."
                >
                    <ul className="flex flex-col gap-3">
                        {data.holidays.map((holiday, index) => {
                            const id = (key: keyof Holiday): string =>
                                fieldId(`holidays.${index}.${key}`);
                            const error = (
                                key: keyof Holiday,
                            ): string | undefined =>
                                errors[`holidays.${index}.${key}`];

                            return (
                                // eslint-disable-next-line react/no-array-index-key -- neue Einträge haben noch keine Kennung
                                <li key={holiday.id ?? `neu-${index}`}>
                                    <Card
                                        aria-label={
                                            holiday.name ||
                                            `Eintrag ${index + 1}`
                                        }
                                    >
                                        <CardContent className="grid gap-4 pt-4 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_auto]">
                                            <Field
                                                id={id('name')}
                                                label="Bezeichnung"
                                                error={error('name')}
                                                required
                                            >
                                                <Input
                                                    value={holiday.name}
                                                    maxLength={120}
                                                    onChange={(event) =>
                                                        change(index, {
                                                            name: event.target
                                                                .value,
                                                        })
                                                    }
                                                />
                                            </Field>
                                            <Field
                                                id={id('valid_from')}
                                                label="Erster Tag"
                                                error={error('valid_from')}
                                                required
                                            >
                                                <DatePicker
                                                    value={holiday.valid_from}
                                                    onChange={(value) =>
                                                        change(index, {
                                                            valid_from: value,
                                                            ...(holiday.valid_until ===
                                                            null
                                                                ? {
                                                                      valid_until:
                                                                          value,
                                                                  }
                                                                : {}),
                                                        })
                                                    }
                                                />
                                            </Field>
                                            <Field
                                                id={id('valid_until')}
                                                label="Letzter Tag"
                                                error={error('valid_until')}
                                                required
                                            >
                                                <DatePicker
                                                    value={holiday.valid_until}
                                                    onChange={(value) =>
                                                        change(index, {
                                                            valid_until: value,
                                                        })
                                                    }
                                                />
                                            </Field>
                                            <IconButton
                                                className="self-end"
                                                label={`${holiday.name || `Eintrag ${index + 1}`} entfernen`}
                                                icon={<Trash2 />}
                                                onClick={() =>
                                                    setData(
                                                        'holidays',
                                                        data.holidays.filter(
                                                            (_, i) =>
                                                                i !== index,
                                                        ),
                                                    )
                                                }
                                            />
                                            <Field
                                                id={id('holiday_type')}
                                                label="Art"
                                                error={error('holiday_type')}
                                            >
                                                <NativeSelect
                                                    value={holiday.holiday_type}
                                                    onChange={(event) =>
                                                        change(index, {
                                                            holiday_type:
                                                                event.target
                                                                    .value,
                                                            ...(event.target
                                                                .value ===
                                                            'holidays'
                                                                ? {}
                                                                : {
                                                                      anchor: null,
                                                                  }),
                                                        })
                                                    }
                                                >
                                                    {Object.entries(types).map(
                                                        ([value, label]) => (
                                                            <option
                                                                key={value}
                                                                value={value}
                                                            >
                                                                {label}
                                                            </option>
                                                        ),
                                                    )}
                                                </NativeSelect>
                                            </Field>
                                            {holiday.holiday_type ===
                                            'holidays' ? (
                                                <Field
                                                    id={id('anchor')}
                                                    label="Gilt für Regeln als"
                                                    error={error('anchor')}
                                                    className="lg:col-span-2"
                                                >
                                                    <NativeSelect
                                                        value={
                                                            holiday.anchor ?? ''
                                                        }
                                                        onChange={(event) =>
                                                            change(index, {
                                                                anchor:
                                                                    event.target
                                                                        .value ||
                                                                    null,
                                                            })
                                                        }
                                                    >
                                                        <option value="">
                                                            keine der fünf
                                                            Schulferien
                                                        </option>
                                                        {Object.entries(
                                                            anchors,
                                                        ).map(
                                                            ([
                                                                value,
                                                                label,
                                                            ]) => (
                                                                <option
                                                                    key={value}
                                                                    value={
                                                                        value
                                                                    }
                                                                >
                                                                    {label}
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                </Field>
                                            ) : null}
                                        </CardContent>
                                    </Card>
                                </li>
                            );
                        })}
                    </ul>
                    <Button
                        variant="outline"
                        className="w-fit"
                        icon={<Plus aria-hidden />}
                        onClick={() =>
                            setData('holidays', [
                                ...data.holidays,
                                {
                                    id: null,
                                    name: '',
                                    holiday_type:
                                        Object.keys(types).find(
                                            (type) => type !== 'holidays',
                                        ) ?? 'holidays',
                                    anchor: null,
                                    valid_from: null,
                                    valid_until: null,
                                },
                            ])
                        }
                    >
                        Eintrag hinzufügen
                    </Button>
                </FieldGroup>

                <FieldGroup
                    title="Trimester"
                    description="Nur ausfüllen, wenn die Schule mit Trimestern arbeitet."
                >
                    <div className="grid items-start gap-4 sm:grid-cols-2">
                        {date(
                            'second_trimester_starts_on',
                            'Beginn 2. Trimester',
                        )}
                        {date(
                            'third_trimester_starts_on',
                            'Beginn 3. Trimester',
                        )}
                    </div>
                </FieldGroup>

                <FormActions
                    sticky
                    // neu: Speichern bleibt möglich, die Vorgaben können schon stimmen
                    dirty={year ? form.isDirty : undefined}
                    saving={form.processing}
                    onCancel={() =>
                        router.visit(
                            year ? `/schuljahre/${year.id}` : '/schuljahre',
                        )
                    }
                />
            </form>
        </AppLayout>
    );
}
