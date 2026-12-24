import { Field, Input, MONTHS_DE, NativeSelect, WEEKDAYS_DE } from '@eduksx/ui';
import type { TimeRule } from '@/types/calendar';

export type RuleOption = {
    key: string;
    name: string;
    description: string | null;
    period: string | null;
};

const DAYS = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

/** Vorgaben beim Wechsel der Art, damit die Vorschau sofort etwas zeigt. */
export function defaultRule(type: string, anchors: RuleOption[]): TimeRule {
    switch (type) {
        case 'date':
            return { type, date: '01-15' };
        case 'range':
            return { type, from: '01-15', until: '02-15' };
        case 'week':
            return { type, week: 10 };
        case 'quarter':
            return { type, quarter: 1 };
        case 'anchor':
            return {
                type,
                anchor: anchors[0]?.key ?? 'school_year_start',
                offset: 0,
                unit: 'days',
            };
        case 'section':
            return { type, section: 'semester', at: 'end', offset: 0 };
        case 'monthly':
            return { type, day: 1 };
        case 'weekly':
            return { type, weekday: 1 };
        default:
            return { type };
    }
}

/** Zeitregel (PLN-F-02): zuerst die Art, danach nur die Felder dieser Art. */
export default function RuleFields({
    rule,
    types,
    anchors,
    error,
    onChange,
}: {
    rule: TimeRule;
    types: RuleOption[];
    anchors: RuleOption[];
    error?: string;
    onChange: (rule: TimeRule) => void;
}) {
    const set = (changes: Partial<TimeRule>): void =>
        onChange({ ...rule, ...changes });
    const type = types.find((option) => option.key === rule.type);

    return (
        <>
            <Field
                id="time_rule"
                label="Wie oft"
                hint={type?.description ?? undefined}
                error={error}
                required
            >
                <NativeSelect
                    value={rule.type}
                    onChange={(event) =>
                        onChange(defaultRule(event.target.value, anchors))
                    }
                >
                    {types.map((option) => (
                        <option key={option.key} value={option.key}>
                            {option.name}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            {rule.type === 'date' ? (
                <MonthDay
                    label="Am"
                    value={rule.date ?? ''}
                    onChange={(date) => set({ date })}
                />
            ) : null}
            {rule.type === 'range' ? (
                <div className="grid items-start gap-4 sm:grid-cols-2">
                    <MonthDay
                        label="Von"
                        value={rule.from ?? ''}
                        onChange={(from) => set({ from })}
                    />
                    <MonthDay
                        label="Bis"
                        value={rule.until ?? ''}
                        onChange={(until) => set({ until })}
                    />
                </div>
            ) : null}
            {rule.type === 'week' ? (
                <NumberField
                    label="Kalenderwoche"
                    min={1}
                    max={53}
                    value={rule.week}
                    onChange={(week) => set({ week })}
                />
            ) : null}
            {rule.type === 'quarter' ? (
                <Field label="Quartal">
                    <NativeSelect
                        value={rule.quarter}
                        onChange={(event) =>
                            set({ quarter: Number(event.target.value) })
                        }
                    >
                        {[
                            '1. Quartal (Januar–März)',
                            '2. Quartal (April–Juni)',
                            '3. Quartal (Juli–September)',
                            '4. Quartal (Oktober–Dezember)',
                        ].map((label, index) => (
                            <option key={label} value={index + 1}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            ) : null}
            {rule.type === 'anchor' ? (
                <>
                    <Offset rule={rule} units onChange={set} />
                    <Field label="Zeitpunkt">
                        <NativeSelect
                            value={rule.anchor}
                            onChange={(event) =>
                                set({ anchor: event.target.value })
                            }
                        >
                            {anchors.map((option) => (
                                <option key={option.key} value={option.key}>
                                    {option.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                </>
            ) : null}
            {rule.type === 'section' ? (
                <>
                    <div className="grid items-start gap-4 sm:grid-cols-2">
                        <Field label="Abschnitt">
                            <NativeSelect
                                value={rule.section}
                                onChange={(event) =>
                                    set({ section: event.target.value })
                                }
                            >
                                <option value="semester">Semester</option>
                                <option value="quarter">Quartal</option>
                                <option value="trimester">Trimester</option>
                            </NativeSelect>
                        </Field>
                        <Field label="Wann">
                            <NativeSelect
                                value={rule.at}
                                onChange={(event) =>
                                    set({ at: event.target.value, offset: 0 })
                                }
                            >
                                <option value="start">Beginn</option>
                                <option value="end">Ende</option>
                                <option value="whole">ganzer Abschnitt</option>
                            </NativeSelect>
                        </Field>
                    </div>
                    {rule.at === 'whole' ? null : (
                        <Offset rule={rule} onChange={set} />
                    )}
                </>
            ) : null}
            {rule.type === 'monthly' ? (
                <Field
                    label="Tag im Monat"
                    hint="Gibt es den Tag in einem Monat nicht, gilt der letzte."
                >
                    <NativeSelect
                        value={String(rule.day)}
                        onChange={(event) =>
                            set({
                                day:
                                    event.target.value === 'last'
                                        ? 'last'
                                        : Number(event.target.value),
                            })
                        }
                    >
                        {Array.from({ length: 31 }, (_, index) => (
                            <option key={index} value={index + 1}>
                                am {index + 1}.
                            </option>
                        ))}
                        <option value="last">am letzten Tag</option>
                    </NativeSelect>
                </Field>
            ) : null}
            {rule.type === 'weekly' ? (
                <Field label="Wochentag">
                    <NativeSelect
                        value={rule.weekday}
                        onChange={(event) =>
                            set({ weekday: Number(event.target.value) })
                        }
                    >
                        {WEEKDAYS_DE.map((label, index) => (
                            <option key={label} value={index + 1}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            ) : null}
        </>
    );
}

/** Tag und Monat ohne Jahr («MM-TT») */
function MonthDay({
    label,
    value,
    onChange,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
}) {
    const month = Number(value.slice(0, 2)) || 1;
    const day = Number(value.slice(3)) || 1;
    const days = DAYS[month - 1] ?? 31;
    const send = (m: number, d: number): void =>
        onChange(
            `${String(m).padStart(2, '0')}-${String(Math.min(d, DAYS[m - 1] ?? 31)).padStart(2, '0')}`,
        );

    return (
        <fieldset className="flex flex-col gap-1.5">
            <legend className="mb-1.5 text-sm font-medium">{label}</legend>
            <div className="flex gap-2">
                <NativeSelect
                    aria-label={`${label}: Tag`}
                    className="w-20"
                    value={day}
                    onChange={(event) =>
                        send(month, Number(event.target.value))
                    }
                >
                    {Array.from({ length: days }, (_, index) => (
                        <option key={index} value={index + 1}>
                            {index + 1}.
                        </option>
                    ))}
                </NativeSelect>
                <NativeSelect
                    aria-label={`${label}: Monat`}
                    value={month}
                    onChange={(event) => send(Number(event.target.value), day)}
                >
                    {MONTHS_DE.map((name, index) => (
                        <option key={name} value={index + 1}>
                            {name}
                        </option>
                    ))}
                </NativeSelect>
            </div>
            {value === '02-29' ? (
                <p className="text-sm text-muted-foreground">
                    In Jahren ohne Schalttag gilt der 28. Februar.
                </p>
            ) : null}
        </fieldset>
    );
}

function Offset({
    rule,
    units = false,
    onChange,
}: {
    rule: TimeRule;
    units?: boolean;
    onChange: (changes: Partial<TimeRule>) => void;
}) {
    const offset = rule.offset ?? 0;
    const direction = offset < 0 ? 'before' : offset > 0 ? 'after' : 'exact';
    const amount = Math.abs(offset);

    return (
        <div className="grid items-start gap-4 sm:grid-cols-3">
            <Field label="Lage">
                <NativeSelect
                    value={direction}
                    onChange={(event) =>
                        onChange({
                            offset:
                                event.target.value === 'exact'
                                    ? 0
                                    : (amount || 1) *
                                      (event.target.value === 'before'
                                          ? -1
                                          : 1),
                        })
                    }
                >
                    <option value="exact">genau am</option>
                    <option value="before">vor</option>
                    <option value="after">nach</option>
                </NativeSelect>
            </Field>
            {direction === 'exact' ? null : (
                <>
                    <NumberField
                        label="Abstand"
                        min={1}
                        max={730}
                        value={amount}
                        onChange={(value) =>
                            onChange({
                                offset:
                                    (value ?? 1) *
                                    (direction === 'before' ? -1 : 1),
                            })
                        }
                    />
                    <Field label="Einheit">
                        <NativeSelect
                            value={units ? rule.unit : 'days'}
                            disabled={!units}
                            onChange={(event) =>
                                onChange({ unit: event.target.value })
                            }
                        >
                            <option value="days">Tage</option>
                            {units ? (
                                <option value="weeks">Wochen</option>
                            ) : null}
                            {units ? (
                                <option value="months">Monate</option>
                            ) : null}
                        </NativeSelect>
                    </Field>
                </>
            )}
        </div>
    );
}

export function NumberField({
    label,
    hint,
    min,
    max,
    value,
    error,
    onChange,
}: {
    label: string;
    hint?: string;
    min: number;
    max: number;
    value: number | null | undefined;
    error?: string;
    onChange: (value: number | undefined) => void;
}) {
    return (
        <Field label={label} hint={hint} error={error}>
            <Input
                type="number"
                inputMode="numeric"
                min={min}
                max={max}
                value={value ?? ''}
                onChange={(event) =>
                    onChange(
                        event.target.value === ''
                            ? undefined
                            : Number(event.target.value),
                    )
                }
            />
        </Field>
    );
}
