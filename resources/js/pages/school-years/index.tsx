import { Link, usePage } from '@inertiajs/react';
import {
    Badge,
    buttonClasses,
    Card,
    CardContent,
    EmptyState,
    formatDayShort,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { Plus } from '@eduksx/ui/lucide';
import AppLayout from '@/layouts/app-layout';
import { TEXT_LINK } from '@/layouts/info-layout';
import { count } from '@/lib/dates';
import type { SharedProps } from '@/types/shared';

type Year = {
    id: string;
    name: string;
    starts_on: string;
    ends_on: string;
    school_days: number;
    hints: number;
    holidays: number;
};

export default function SchoolYears({
    years,
    today,
}: {
    years: Year[];
    today: string;
}) {
    const can = usePage<SharedProps>().props.auth?.can ?? {};
    const create = can['school_years.write'] ? (
        <Link href="/schuljahre/neu" className={buttonClasses()}>
            <Plus aria-hidden className="size-4" />
            Schuljahr erfassen
        </Link>
    ) : null;

    return (
        <AppLayout
            title="Schuljahre"
            description="Ferien, freie Tage und Semester bestimmen, wann Termine mit Bezug auf das Schuljahr stattfinden."
            actions={years.length > 0 ? create : null}
        >
            {years.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            title="Noch kein Schuljahr"
                            description="Mit dem ersten Schuljahr erscheinen auch Termine wie «zwei Wochen vor den Herbstferien»."
                            action={create}
                        />
                    </CardContent>
                </Card>
            ) : (
                <Table scrollLabel="Schuljahre">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Schuljahr</TableHead>
                            <TableHead>Erster Schultag</TableHead>
                            <TableHead>Letzter Schultag</TableHead>
                            <TableHead numeric>Schultage</TableHead>
                            <TableHead numeric>Ferien und freie Tage</TableHead>
                            <TableHead>Prüfung</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {years.map((year) => (
                            <TableRow key={year.id}>
                                <TableCell className="font-medium">
                                    <Link
                                        href={`/schuljahre/${year.id}`}
                                        className={TEXT_LINK}
                                    >
                                        {year.name}
                                    </Link>{' '}
                                    {year.starts_on <= today &&
                                    today <= year.ends_on ? (
                                        <Badge variant="info">läuft</Badge>
                                    ) : null}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {formatDayShort(year.starts_on)}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {formatDayShort(year.ends_on)}
                                </TableCell>
                                <TableCell numeric>
                                    {year.school_days}
                                </TableCell>
                                <TableCell numeric>{year.holidays}</TableCell>
                                <TableCell>
                                    {year.hints > 0 ? (
                                        <Badge variant="warning">
                                            {count(
                                                year.hints,
                                                'Hinweis',
                                                'Hinweise',
                                            )}
                                        </Badge>
                                    ) : (
                                        <Badge variant="success">
                                            in Ordnung
                                        </Badge>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </AppLayout>
    );
}
