import { Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    Button,
    Checkbox,
    cn,
    DeleteButton,
    Dialog,
    EmptyState,
    Field,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
    Textarea,
    ValueBadge,
} from '@eduksx/ui';
import type { ValueColor } from '@eduksx/ui';
import { Pencil, Plus } from '@eduksx/ui/lucide';
import { useState } from 'react';
import type { FormEvent } from 'react';
import AppLayout from '@/layouts/app-layout';
import { FOCUS_RING } from '@/lib/focus';
import type { SharedProps } from '@/types/shared';

type Row = {
    id: string;
    code: string;
    name: string;
    description: string | null;
    color: ValueColor;
    position: number;
    is_active: boolean;
    lock_version: number;
    used: number;
    period_id: string | null;
    times_per_year: number | null;
};

const COLOR_NAMES: Record<string, string> = {
    brand: 'Hauptfarbe',
    slate: 'Grau',
    sky: 'Hellblau',
    cyan: 'Cyan',
    teal: 'Petrol',
    emerald: 'Grün',
    amber: 'Bernstein',
    orange: 'Orange',
    rose: 'Rosa',
    violet: 'Violett',
    indigo: 'Indigo',
};

/** Kataloge (PLN-F-13): Bereiche, Rollen, Quellen sowie Zeitpunkte, Intervalle und Perioden der Zeitregeln. */
export default function AdminCatalogs({
    catalog,
    catalogs,
    one,
    fixed,
    rows,
    periods,
    colors,
}: {
    catalog: string;
    catalogs: Record<string, string>;
    one: string;
    fixed: boolean;
    rows: Row[];
    periods: { id: string; name: string }[];
    colors: ValueColor[];
}) {
    const { errors } = usePage<SharedProps>().props;
    const [editing, setEditing] = useState<Row | 'new' | null>(null);
    const periodNames = new Map(
        periods.map((period) => [period.id, period.name]),
    );
    const showUsage = !fixed;

    return (
        <AppLayout
            title="Kataloge"
            description="Auswahllisten für Termine. Was verwendet wird, lässt sich nicht löschen, aber mit «Aktiv» aus der Auswahl nehmen."
            actions={
                fixed ? null : (
                    <Button
                        icon={<Plus aria-hidden />}
                        onClick={() => setEditing('new')}
                    >
                        {one} hinzufügen
                    </Button>
                )
            }
        >
            <nav aria-label="Kataloge">
                <ul className="flex flex-wrap gap-1 border-b border-border">
                    {Object.entries(catalogs).map(([key, name]) => (
                        <li key={key}>
                            <Link
                                href={`/admin/kataloge/${key}`}
                                aria-current={
                                    key === catalog ? 'page' : undefined
                                }
                                className={cn(
                                    'inline-block border-b-2 px-3 py-2 text-sm',
                                    FOCUS_RING,
                                    key === catalog
                                        ? 'border-primary-mark font-medium'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {name}
                            </Link>
                        </li>
                    ))}
                </ul>
            </nav>
            {errors['delete'] ? (
                <Alert variant="destructive" announce>
                    {errors['delete']}
                </Alert>
            ) : null}
            {fixed ? (
                <Alert variant="info">
                    Diese Liste gehört zur Berechnung der Termine. Ändern lassen
                    sich Bezeichnung, Beschreibung, Farbe, Reihenfolge und ob
                    der Eintrag zur Auswahl steht.
                </Alert>
            ) : null}
            {rows.length === 0 ? (
                <EmptyState title="Noch keine Einträge" />
            ) : (
                <Table scrollLabel={catalogs[catalog] ?? 'Katalog'}>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Kürzel</TableHead>
                            <TableHead>Bezeichnung</TableHead>
                            <TableHead>Beschreibung</TableHead>
                            {catalog === 'intervalle' ? (
                                <TableHead>Periode</TableHead>
                            ) : null}
                            {catalog === 'perioden' ? (
                                <TableHead numeric>Anzahl pro Jahr</TableHead>
                            ) : null}
                            {showUsage ? (
                                <TableHead numeric>Verwendet</TableHead>
                            ) : null}
                            <TableHead>Zustand</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktionen</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {rows.map((row) => (
                            <TableRow key={row.id}>
                                <TableCell>
                                    <ValueBadge color={row.color}>
                                        {row.code}
                                    </ValueBadge>
                                </TableCell>
                                <TableCell className="font-medium">
                                    {row.name}
                                </TableCell>
                                <TableCell className="text-muted-foreground">
                                    {row.description}
                                </TableCell>
                                {catalog === 'intervalle' ? (
                                    <TableCell>
                                        {row.period_id
                                            ? periodNames.get(row.period_id)
                                            : ''}
                                    </TableCell>
                                ) : null}
                                {catalog === 'perioden' ? (
                                    <TableCell numeric>
                                        {row.times_per_year}
                                    </TableCell>
                                ) : null}
                                {showUsage ? (
                                    <TableCell numeric>{row.used}</TableCell>
                                ) : null}
                                <TableCell>
                                    {row.is_active ? (
                                        <Badge variant="success">aktiv</Badge>
                                    ) : (
                                        <Badge variant="secondary">
                                            nicht aktiv
                                        </Badge>
                                    )}
                                </TableCell>
                                <TableCell>
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            icon={<Pencil aria-hidden />}
                                            aria-label={`Bearbeiten: ${row.name}`}
                                            onClick={() => setEditing(row)}
                                        >
                                            Bearbeiten
                                        </Button>
                                        {fixed ? null : (
                                            <DeleteButton
                                                size="sm"
                                                iconOnly
                                                itemName={row.name}
                                                itemKind={one}
                                                disabled={row.used > 0}
                                                onDelete={() =>
                                                    router.delete(
                                                        `/admin/kataloge/${catalog}/${row.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            />
                                        )}
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
            {editing ? (
                <EditDialog
                    catalog={catalog}
                    one={one}
                    row={editing === 'new' ? null : editing}
                    position={
                        Math.max(0, ...rows.map((row) => row.position)) + 10
                    }
                    periods={periods}
                    colors={colors}
                    onClose={() => setEditing(null)}
                />
            ) : null}
        </AppLayout>
    );
}

function EditDialog({
    catalog,
    one,
    row,
    position,
    periods,
    colors,
    onClose,
}: {
    catalog: string;
    one: string;
    row: Row | null;
    position: number;
    periods: { id: string; name: string }[];
    colors: ValueColor[];
    onClose: () => void;
}) {
    const form = useForm({
        code: row?.code ?? '',
        name: row?.name ?? '',
        description: row?.description ?? '',
        color: row?.color ?? 'slate',
        position: String(row?.position ?? position),
        is_active: row?.is_active ?? true,
        lock_version: row?.lock_version ?? 1,
        ...(catalog === 'perioden'
            ? { times_per_year: String(row?.times_per_year ?? 1) }
            : {}),
        ...(catalog === 'intervalle'
            ? { period_id: row?.period_id ?? null }
            : {}),
    });
    const { data, setData } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (row) {
            form.put(`/admin/kataloge/${catalog}/${row.id}`, options);
        } else {
            form.post(`/admin/kataloge/${catalog}`, options);
        }
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title={row ? `${one} bearbeiten` : `${one} hinzufügen`}
            footer={
                <>
                    <Button variant="outline" onClick={onClose}>
                        Abbrechen
                    </Button>
                    <Button
                        type="submit"
                        form="katalog"
                        loading={form.processing}
                    >
                        Speichern
                    </Button>
                </>
            }
        >
            <form
                id="katalog"
                onSubmit={submit}
                noValidate
                className="flex flex-col gap-4"
            >
                <div className="grid gap-4 sm:grid-cols-[8rem_1fr]">
                    <Field label="Kürzel" error={errors['code']} required>
                        <Input
                            value={data.code}
                            maxLength={20}
                            onChange={(event) =>
                                setData('code', event.target.value)
                            }
                        />
                    </Field>
                    <Field label="Bezeichnung" error={errors['name']} required>
                        <Input
                            value={data.name}
                            maxLength={120}
                            onChange={(event) =>
                                setData('name', event.target.value)
                            }
                        />
                    </Field>
                </div>
                <Field label="Beschreibung" error={errors['description']}>
                    <Textarea
                        rows={2}
                        value={data.description}
                        maxLength={500}
                        onChange={(event) =>
                            setData('description', event.target.value)
                        }
                    />
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Farbe" error={errors['color']}>
                        <NativeSelect
                            value={data.color}
                            onChange={(event) =>
                                setData(
                                    'color',
                                    event.target.value as ValueColor,
                                )
                            }
                        >
                            {colors.map((color) => (
                                <option key={color} value={color}>
                                    {COLOR_NAMES[color] ?? color}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field
                        label="Reihenfolge"
                        hint="kleine Zahl zuerst"
                        error={errors['position']}
                    >
                        <Input
                            type="number"
                            min={0}
                            max={9999}
                            value={data.position}
                            onChange={(event) =>
                                setData('position', event.target.value)
                            }
                        />
                    </Field>
                </div>
                {data.times_per_year === undefined ? null : (
                    <Field
                        label="Anzahl pro Jahr"
                        error={errors['times_per_year']}
                        required
                    >
                        <Input
                            type="number"
                            step="any"
                            min={0}
                            value={data.times_per_year}
                            onChange={(event) =>
                                setData('times_per_year', event.target.value)
                            }
                        />
                    </Field>
                )}
                {data.period_id === undefined ? null : (
                    <Field label="Periode" error={errors['period_id']}>
                        <NativeSelect
                            value={data.period_id ?? ''}
                            onChange={(event) =>
                                setData('period_id', event.target.value || null)
                            }
                        >
                            <option value="">keine</option>
                            {periods.map((period) => (
                                <option key={period.id} value={period.id}>
                                    {period.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                )}
                <Checkbox
                    label="Aktiv"
                    hint="steht bei Terminen zur Auswahl"
                    checked={data.is_active}
                    onChange={(event) =>
                        setData('is_active', event.target.checked)
                    }
                />
            </form>
        </Dialog>
    );
}
