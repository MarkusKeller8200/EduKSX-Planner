import {
    Button,
    Checkbox,
    Collapsible,
    Field,
    NativeSelect,
    SearchField,
} from '@eduksx/ui';
import { useEffect, useRef, useState } from 'react';
import type { Catalogs } from '@/types/calendar';

export type Filter = {
    bereich: string | null;
    rolle: string | null;
    quelle: string | null;
    art: string | null;
    regel: string | null;
    suche: string;
    offen: boolean;
    ablauf: boolean;
};

export const filterCount = (filter: Filter): number =>
    Object.values(filter).filter(Boolean).length;

/** Filter des Kalenders; jede Wahl gilt sofort und steht in der Adresse. */
export default function FilterBar({
    filter,
    catalogs,
    types,
    ruleGroups,
    onChange,
}: {
    filter: Filter;
    catalogs: Catalogs;
    types: Record<string, string>;
    ruleGroups: Record<string, string>;
    onChange: (changes: Partial<Filter>) => void;
}) {
    const [search, setSearch] = useState(filter.suche);
    const timer = useRef<number | undefined>(undefined);
    useEffect(() => () => window.clearTimeout(timer.current), []);

    const searchFor = (value: string): void => {
        setSearch(value);
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(
            () => onChange({ suche: value }),
            350,
        );
    };
    const used = filterCount(filter);
    const select = (
        key: 'bereich' | 'rolle' | 'quelle' | 'art' | 'regel',
        label: string,
        all: string,
        options: [string, string][],
    ) => (
        <Field label={label}>
            <NativeSelect
                value={filter[key] ?? ''}
                onChange={(event) =>
                    onChange({ [key]: event.target.value || null })
                }
            >
                <option value="">{all}</option>
                {options.map(([value, name]) => (
                    <option key={value} value={value}>
                        {name}
                    </option>
                ))}
            </NativeSelect>
        </Field>
    );
    const names = (entries: Catalogs['areas']): [string, string][] =>
        entries.map((entry) => [
            entry.id,
            entry.active ? entry.name : `${entry.name} (nicht mehr aktiv)`,
        ]);

    return (
        <Collapsible
            title={used > 0 ? `Filter (${used} aktiv)` : 'Filter'}
            defaultOpen={used > 0}
        >
            <div
                role="search"
                aria-label="Termine filtern"
                className="grid gap-4 pt-3 sm:grid-cols-2 lg:grid-cols-3"
            >
                <Field label="Titel, Ort oder Notiz">
                    <SearchField value={search} onValueChange={searchFor} />
                </Field>
                {select(
                    'bereich',
                    'Bereich',
                    'alle Bereiche',
                    names(catalogs.areas),
                )}
                {select('rolle', 'Rolle', 'alle Rollen', names(catalogs.roles))}
                {select('art', 'Art', 'alle Arten', Object.entries(types))}
                {select(
                    'quelle',
                    'Quelle',
                    'alle Quellen',
                    names(catalogs.sources),
                )}
                {select(
                    'regel',
                    'Regel',
                    'alle Regeln',
                    Object.entries(ruleGroups),
                )}
                <div className="flex flex-wrap items-center gap-x-6 gap-y-2 sm:col-span-2 lg:col-span-3">
                    <Checkbox
                        label="nur offene"
                        checked={filter.offen}
                        onChange={(event) =>
                            onChange({ offen: event.target.checked })
                        }
                    />
                    <Checkbox
                        label="nur mit Ablauf"
                        checked={filter.ablauf}
                        onChange={(event) =>
                            onChange({ ablauf: event.target.checked })
                        }
                    />
                    {used > 0 ? (
                        <Button
                            variant="link"
                            onClick={() => {
                                setSearch('');
                                onChange({
                                    bereich: null,
                                    rolle: null,
                                    quelle: null,
                                    art: null,
                                    regel: null,
                                    suche: '',
                                    offen: false,
                                    ablauf: false,
                                });
                            }}
                        >
                            Alle Filter entfernen
                        </Button>
                    ) : null}
                </div>
            </div>
        </Collapsible>
    );
}
