import { router } from '@inertiajs/react';
import {
    Button,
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
import AppLayout from '@/layouts/app-layout';

export default function EventTrash({
    days,
    events,
}: {
    days: number;
    events: {
        id: string;
        title: string;
        area: string;
        rule: string;
        deleted_on: string;
    }[];
}) {
    return (
        <AppLayout
            title="Papierkorb"
            description={`Gelöschte Termine bleiben ${days} Tage hier und werden danach endgültig gelöscht.`}
        >
            {events.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState title="Der Papierkorb ist leer" />
                    </CardContent>
                </Card>
            ) : (
                <Table scrollLabel="Gelöschte Termine">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Termin</TableHead>
                            <TableHead>Bereich</TableHead>
                            <TableHead>Regel</TableHead>
                            <TableHead>Gelöscht am</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktion</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {events.map((event) => (
                            <TableRow key={event.id}>
                                <TableCell className="font-medium">
                                    {event.title}
                                </TableCell>
                                <TableCell>{event.area}</TableCell>
                                <TableCell>{event.rule}</TableCell>
                                <TableCell className="tabular-nums">
                                    {formatDayShort(event.deleted_on)}
                                </TableCell>
                                <TableCell className="text-right">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        aria-label={`Wiederherstellen: ${event.title}`}
                                        onClick={() =>
                                            router.post(
                                                `/termine/${event.id}/wiederherstellen`,
                                            )
                                        }
                                    >
                                        Wiederherstellen
                                    </Button>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </AppLayout>
    );
}
