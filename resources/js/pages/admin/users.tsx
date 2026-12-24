import { router, useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Badge,
    Button,
    Dialog,
    Field,
    formatDayShort,
    Input,
    MoreMenu,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { UserPlus } from '@eduksx/ui/lucide';
import { useState } from 'react';
import type { FormEvent } from 'react';
import SecretDialog from '@/components/secret-dialog';
import AppLayout from '@/layouts/app-layout';
import type { SharedProps } from '@/types/shared';

type User = {
    id: string;
    name: string;
    email: string;
    role: string;
    active: boolean;
    two_factor: boolean;
    last_login_on: string | null;
    self: boolean;
};

type TrashedUser = {
    id: string;
    name: string;
    email: string;
    erased_on: string;
};

/** Was die Rolle darf; Einzelheiten in docs/ROLLEN-RECHTE.md */
const ROLE_HINTS: Record<string, string> = {
    reader: 'Kalender ansehen und abonnieren',
    editor: 'Termine und Schuljahre führen, als erledigt vermerken',
    admin: 'alles, dazu Kataloge, Benutzer, Servicekonten und Einstellungen',
};

export default function AdminUsers({
    users,
    trash,
    roles,
    initial,
}: {
    users: User[];
    trash: TrashedUser[];
    roles: Record<string, string>;
    initial: { name: string; password: string } | null;
}) {
    const { errors } = usePage<SharedProps>().props;
    const [creating, setCreating] = useState(false);
    const [resetting, setResetting] = useState<User | null>(null);
    const [locking, setLocking] = useState<User | null>(null);
    const [deleting, setDeleting] = useState<User | null>(null);
    const update = (
        user: User,
        changes: { role?: string; active?: boolean },
    ): void =>
        router.put(
            `/admin/benutzer/${user.id}`,
            { role: user.role, active: user.active, ...changes },
            { preserveScroll: true },
        );

    return (
        <AppLayout
            title="Benutzer"
            description="Lokale Konten mit Passwort und zweitem Faktor. Später kann die Anmeldung über EduKSX-Ident dazukommen."
            actions={
                <Button
                    icon={<UserPlus aria-hidden />}
                    onClick={() => setCreating(true)}
                >
                    Konto anlegen
                </Button>
            }
        >
            {errors['user'] || (errors['role'] && !creating) ? (
                <Alert variant="destructive" announce>
                    {errors['user'] ?? errors['role']}
                </Alert>
            ) : null}
            {initial ? (
                <SecretDialog
                    key={initial.password}
                    title={`Startpasswort für ${initial.name}`}
                    label="Startpasswort"
                    value={initial.password}
                >
                    Bitte auf sicherem Weg weitergeben, am besten mündlich. Bei
                    der ersten Anmeldung richtet die Person den zweiten Faktor
                    ein und setzt ein eigenes Passwort.
                </SecretDialog>
            ) : null}
            <Table scrollLabel="Konten">
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>E-Mail</TableHead>
                        <TableHead>Rolle</TableHead>
                        <TableHead>Zustand</TableHead>
                        <TableHead>Letzte Anmeldung</TableHead>
                        <TableHead>
                            <span className="sr-only">Aktionen</span>
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {users.map((user) => (
                        <TableRow key={user.id}>
                            <TableCell className="font-medium">
                                {user.name}{' '}
                                {user.self ? (
                                    <Badge variant="outline">Sie</Badge>
                                ) : null}
                            </TableCell>
                            <TableCell className="break-all">
                                {user.email}
                            </TableCell>
                            <TableCell>
                                <NativeSelect
                                    aria-label={`Rolle von ${user.name}`}
                                    className="w-44"
                                    value={user.role}
                                    onChange={(event) =>
                                        update(user, {
                                            role: event.target.value,
                                        })
                                    }
                                >
                                    {Object.entries(roles).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </NativeSelect>
                            </TableCell>
                            <TableCell>
                                {!user.active ? (
                                    <Badge variant="destructive">
                                        gesperrt
                                    </Badge>
                                ) : user.two_factor ? (
                                    <Badge variant="success">aktiv</Badge>
                                ) : (
                                    <Badge variant="warning">
                                        noch nicht eingerichtet
                                    </Badge>
                                )}
                            </TableCell>
                            <TableCell className="tabular-nums">
                                {user.last_login_on
                                    ? formatDayShort(user.last_login_on)
                                    : 'noch nie'}
                            </TableCell>
                            <TableCell className="text-right">
                                <MoreMenu
                                    label={`Aktionen für ${user.name}`}
                                    items={[
                                        {
                                            id: 'reset',
                                            label: 'Zugang zurücksetzen',
                                            disabled: user.self,
                                            onSelect: () => setResetting(user),
                                        },
                                        user.active
                                            ? {
                                                  id: 'lock',
                                                  label: 'Sperren',
                                                  destructive: true,
                                                  onSelect: () =>
                                                      setLocking(user),
                                              }
                                            : {
                                                  id: 'unlock',
                                                  label: 'Entsperren',
                                                  onSelect: () =>
                                                      update(user, {
                                                          active: true,
                                                      }),
                                              },
                                        {
                                            id: 'delete',
                                            label: 'Löschen',
                                            destructive: true,
                                            disabled: user.self,
                                            onSelect: () => setDeleting(user),
                                        },
                                    ]}
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            {trash.length > 0 ? <Trash users={trash} /> : null}
            <section aria-labelledby="rollen" className="text-sm">
                <h2 id="rollen" className="mb-2 text-lg font-semibold">
                    Rollen
                </h2>
                <dl className="grid gap-x-6 gap-y-1 sm:grid-cols-[10rem_1fr]">
                    {Object.entries(roles).map(([value, label]) => (
                        <div key={value} className="contents">
                            <dt className="font-medium">{label}</dt>
                            <dd className="text-muted-foreground">
                                {ROLE_HINTS[value]}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>
            {creating ? (
                <CreateDialog
                    roles={roles}
                    onClose={() => setCreating(false)}
                />
            ) : null}
            <AlertDialog
                open={resetting !== null}
                onOpenChange={(open) => (open ? undefined : setResetting(null))}
                title={`Zugang von ${resetting?.name ?? ''} zurücksetzen?`}
                description="Die Person wird abgemeldet und braucht ein neues Startpasswort. Den zweiten Faktor richtet sie danach neu ein."
                confirmLabel="Zurücksetzen"
                tone="default"
                onConfirm={() =>
                    router.post(
                        `/admin/benutzer/${resetting?.id}/zuruecksetzen`,
                    )
                }
            />
            <AlertDialog
                open={locking !== null}
                onOpenChange={(open) => (open ? undefined : setLocking(null))}
                title={`Konto von ${locking?.name ?? ''} sperren?`}
                description="Die Person wird sofort abgemeldet, und ihre Kalender-Abos liefern nichts mehr. Sie können das Konto jederzeit wieder entsperren."
                confirmLabel="Sperren"
                onConfirm={() => {
                    if (locking) {
                        update(locking, { active: false });
                    }
                }}
            />
            <AlertDialog
                open={deleting !== null}
                onOpenChange={(open) => (open ? undefined : setDeleting(null))}
                title={`Konto von ${deleting?.name ?? ''} löschen?`}
                description="Für Personen, die die Schule verlassen. Sie werden sofort abgemeldet. Das Konto lässt sich noch 30 Tage lang wiederherstellen, danach verschwindet es samt Kalender-Abos."
                confirmLabel="Löschen"
                onConfirm={() =>
                    router.delete(`/admin/benutzer/${deleting?.id}`)
                }
            />
        </AppLayout>
    );
}

/** Gelöschte Konten bis zum Ablauf der Frist */
function Trash({ users }: { users: TrashedUser[] }) {
    const [erasing, setErasing] = useState<TrashedUser | null>(null);

    return (
        <section aria-labelledby="geloescht" className="text-sm">
            <h2 id="geloescht" className="mb-2 text-lg font-semibold">
                Gelöschte Konten
            </h2>
            <ul className="divide-y divide-border">
                {users.map((user) => (
                    <li
                        key={user.id}
                        className="flex flex-wrap items-center justify-between gap-2 py-2"
                    >
                        <div>
                            <p className="font-medium">{user.name}</p>
                            <p className="break-all text-muted-foreground">
                                {user.email}, endgültig gelöscht am{' '}
                                {formatDayShort(user.erased_on)}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                aria-label={`Wiederherstellen: ${user.name}`}
                                onClick={() =>
                                    router.post(
                                        `/admin/benutzer/${user.id}/wiederherstellen`,
                                    )
                                }
                            >
                                Wiederherstellen
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                aria-label={`Endgültig löschen: ${user.name}`}
                                onClick={() => setErasing(user)}
                            >
                                Endgültig löschen
                            </Button>
                        </div>
                    </li>
                ))}
            </ul>
            <AlertDialog
                open={erasing !== null}
                onOpenChange={(open) => (open ? undefined : setErasing(null))}
                title={`Konto von ${erasing?.name ?? ''} endgültig löschen?`}
                description="Zum Beispiel, wenn die Person die Löschung verlangt. Das lässt sich nicht rückgängig machen. Ihre Termine bleiben ohne Namen bestehen."
                confirmLabel="Endgültig löschen"
                onConfirm={() =>
                    router.delete(`/admin/benutzer/${erasing?.id}/endgueltig`)
                }
            />
        </section>
    );
}

function CreateDialog({
    roles,
    onClose,
}: {
    roles: Record<string, string>;
    onClose: () => void;
}) {
    const form = useForm({ name: '', email: '', role: 'reader' });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post('/admin/benutzer', { onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title="Konto anlegen"
            footer={
                <>
                    <Button variant="outline" onClick={onClose}>
                        Abbrechen
                    </Button>
                    <Button
                        type="submit"
                        form="konto"
                        loading={form.processing}
                    >
                        Anlegen
                    </Button>
                </>
            }
        >
            <form id="konto" onSubmit={submit} className="flex flex-col gap-4">
                <Field label="Name" error={form.errors.name} required>
                    <Input
                        value={form.data.name}
                        maxLength={120}
                        autoComplete="off"
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label="E-Mail"
                    hint="dient nur der Anmeldung; das Programm verschickt keine Mails"
                    error={form.errors.email}
                    required
                >
                    <Input
                        type="email"
                        value={form.data.email}
                        maxLength={254}
                        autoComplete="off"
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Rolle"
                    hint={ROLE_HINTS[form.data.role]}
                    error={form.errors.role}
                    required
                >
                    <NativeSelect
                        value={form.data.role}
                        onChange={(event) =>
                            form.setData('role', event.target.value)
                        }
                    >
                        {Object.entries(roles).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            </form>
        </Dialog>
    );
}
