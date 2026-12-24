import { Link, router, usePage } from '@inertiajs/react';
import {
    Alert,
    Badge,
    buttonClasses,
    Card,
    CardContent,
    CardHeader,
    daysBetween,
    DeleteButton,
    formatDayShort,
    Metric,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Pencil } from '@eduksx/ui/lucide';
import AppLayout from '@/layouts/app-layout';
import { rangeText } from '@/lib/dates';
import type { SchoolYearData } from '@/types/school-year';
import type { SharedProps } from '@/types/shared';

export default function SchoolYearShow({
    year,
    check,
    types,
    anchors,
}: {
    year: SchoolYearData & { id: string };
    check: {
        school_days: number;
        first_semester: number | null;
        second_semester: number | null;
        hints: string[];
    };
    types: Record<string, string>;
    anchors: Record<string, string>;
}) {
    const can = usePage<SharedProps>().props.auth?.can ?? {};
    const dates: [string, string | null][] = [
        ['Schuljahreswechsel', year.changeover_on],
        ['Erster Schultag', year.starts_on],
        ['Ende 1. Semester', year.first_semester_ends_on],
        ['Beginn 2. Semester', year.second_semester_starts_on],
        ['Beginn 2. Trimester', year.second_trimester_starts_on],
        ['Beginn 3. Trimester', year.third_trimester_starts_on],
        ['Letzter Schultag', year.ends_on],
    ];
    const holidays = year.holidays.toSorted((a, b) =>
        (a.valid_from ?? '').localeCompare(b.valid_from ?? ''),
    );

    return (
        <AppLayout
            title={`Schuljahr ${year.name}`}
            optimized
            actions={
                can['school_years.write'] ? (
                    <>
                        <DeleteButton
                            itemName={year.name}
                            itemKind="Schuljahr"
                            consequence="Ferien und Semester dieses Schuljahrs gehen verloren. Termine mit Bezug darauf erscheinen nicht mehr. Das lässt sich nicht rückgängig machen."
                            onDelete={() =>
                                router.delete(`/schuljahre/${year.id}`)
                            }
                        />
                        <Link
                            href={`/schuljahre/${year.id}/bearbeiten`}
                            className={buttonClasses()}
                        >
                            <Pencil aria-hidden className="size-4" />
                            Bearbeiten
                        </Link>
                    </>
                ) : null
            }
        >
            {check.hints.length > 0 ? (
                <Alert variant="warning" title="Bitte prüfen">
                    <ul className="flex list-disc flex-col gap-1 pl-5">
                        {check.hints.map((hint) => (
                            <li key={hint}>{hint}</li>
                        ))}
                    </ul>
                </Alert>
            ) : null}
            <div className="grid gap-4 sm:grid-cols-3">
                <Metric label="Schultage" value={check.school_days} />
                <Metric
                    label="davon 1. Semester"
                    value={check.first_semester ?? '–'}
                />
                <Metric
                    label="davon 2. Semester"
                    value={check.second_semester ?? '–'}
                />
            </div>
            <Card>
                <CardHeader title="Eckdaten" />
                <CardContent>
                    <dl className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[12rem_1fr]">
                        {dates.map(([label, day]) =>
                            day ? (
                                <div key={label} className="contents">
                                    <dt className="text-muted-foreground">
                                        {label}
                                    </dt>
                                    <dd className="tabular-nums">
                                        {rangeText(day, day)}
                                    </dd>
                                </div>
                            ) : null,
                        )}
                    </dl>
                </CardContent>
            </Card>
            <section aria-labelledby="ferien" className="flex flex-col gap-3">
                <h2 id="ferien" className="text-lg font-semibold">
                    Ferien und freie Tage
                </h2>
                <p className="text-sm text-muted-foreground">
                    Gesetzliche Feiertage im Kanton Zürich rechnet das Programm
                    selbst; sie müssen nicht erfasst sein.
                </p>
                <Table scrollLabel="Tabelle der Ferien und freien Tage">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Bezeichnung</TableHead>
                            <TableHead>Art</TableHead>
                            <TableHead>Erster Tag</TableHead>
                            <TableHead>Letzter Tag</TableHead>
                            <TableHead numeric>Tage</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {holidays.map((holiday) => (
                            <TableRow key={holiday.id}>
                                <TableCell className="font-medium">
                                    {holiday.name}
                                    {holiday.anchor &&
                                    anchors[holiday.anchor] !== holiday.name ? (
                                        <span className="font-normal text-muted-foreground">
                                            {' '}
                                            (gilt als {anchors[holiday.anchor]})
                                        </span>
                                    ) : null}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline">
                                        {types[holiday.holiday_type]}
                                    </Badge>
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {holiday.valid_from
                                        ? formatDayShort(holiday.valid_from)
                                        : ''}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {holiday.valid_until
                                        ? formatDayShort(holiday.valid_until)
                                        : ''}
                                </TableCell>
                                <TableCell numeric>
                                    {holiday.valid_from && holiday.valid_until
                                        ? daysBetween(
                                              holiday.valid_from,
                                              holiday.valid_until,
                                          ) + 1
                                        : ''}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </section>
        </AppLayout>
    );
}
