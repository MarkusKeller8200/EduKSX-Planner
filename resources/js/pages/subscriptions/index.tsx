import { router, useForm } from '@inertiajs/react';
import {
    Button,
    Card,
    CardContent,
    CardHeader,
    DeleteButton,
    EmptyState,
    Field,
    formatDayShort,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import type { FormEvent } from 'react';
import SecretDialog from '@/components/secret-dialog';
import AppLayout from '@/layouts/app-layout';
import type { CatalogEntry } from '@/types/calendar';

type Subscription = {
    id: string;
    name: string;
    role: string | null;
    created_on: string;
    last_used_on: string | null;
};

/** Kalender-Abos (PLN-F-07): der Schulkalender im eigenen Kalenderprogramm. */
export default function Subscriptions({
    subscriptions,
    roles,
    new_url: newUrl,
}: {
    subscriptions: Subscription[];
    roles: CatalogEntry[];
    new_url: string | null;
}) {
    const form = useForm<{ name: string; calendar_role_id: string | null }>({
        name: '',
        calendar_role_id: null,
    });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post('/abos', { onSuccess: () => form.reset() });
    };

    return (
        <AppLayout
            title="Kalender-Abos"
            optimized
            description="Der Schulkalender im eigenen Kalenderprogramm, zum Beispiel in Outlook oder auf dem Handy. Änderungen kommen dort von selbst an."
        >
            {newUrl ? (
                <SecretDialog
                    key={newUrl}
                    title="Adresse des Abos"
                    label="Adresse"
                    value={newUrl}
                >
                    Im Kalenderprogramm «Kalender abonnieren» oder «Aus dem
                    Internet» wählen und diese Adresse einfügen. Wer die Adresse
                    kennt, kann den Kalender lesen; geben Sie sie nicht weiter.
                </SecretDialog>
            ) : null}
            <Card>
                <CardHeader title="Neues Abo" />
                <CardContent>
                    <form
                        onSubmit={submit}
                        className="grid items-start gap-4 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <Field
                            label="Bezeichnung"
                            hint="z. B. Handy"
                            error={form.errors.name}
                            required
                        >
                            <Input
                                value={form.data.name}
                                maxLength={80}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label="Welche Termine"
                            hint="nach zuständiger Rolle"
                            error={form.errors.calendar_role_id}
                        >
                            <NativeSelect
                                value={form.data.calendar_role_id ?? ''}
                                onChange={(event) =>
                                    form.setData(
                                        'calendar_role_id',
                                        event.target.value || null,
                                    )
                                }
                            >
                                <option value="">alle Termine</option>
                                {roles.map((role) => (
                                    <option key={role.id} value={role.id}>
                                        nur {role.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Button
                            type="submit"
                            loading={form.processing}
                            className="sm:mt-12"
                        >
                            Abo anlegen
                        </Button>
                    </form>
                </CardContent>
            </Card>
            {subscriptions.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState
                            title="Noch kein Abo"
                            description="Sie sehen hier nur Ihre eigenen Abos."
                        />
                    </CardContent>
                </Card>
            ) : (
                <Table scrollLabel="Meine Abos">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Bezeichnung</TableHead>
                            <TableHead>Termine</TableHead>
                            <TableHead>Angelegt am</TableHead>
                            <TableHead>Zuletzt abgerufen</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktion</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {subscriptions.map((subscription) => (
                            <TableRow key={subscription.id}>
                                <TableCell className="font-medium">
                                    {subscription.name}
                                </TableCell>
                                <TableCell>
                                    {subscription.role ?? 'alle'}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {formatDayShort(subscription.created_on)}
                                </TableCell>
                                <TableCell className="tabular-nums">
                                    {subscription.last_used_on
                                        ? formatDayShort(
                                              subscription.last_used_on,
                                          )
                                        : 'noch nie'}
                                </TableCell>
                                <TableCell className="text-right">
                                    <DeleteButton
                                        size="sm"
                                        itemName={subscription.name}
                                        itemKind="Abo"
                                        consequence="Die Adresse funktioniert danach nicht mehr."
                                        onDelete={() =>
                                            router.delete(
                                                `/abos/${subscription.id}`,
                                            )
                                        }
                                    />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            )}
        </AppLayout>
    );
}
