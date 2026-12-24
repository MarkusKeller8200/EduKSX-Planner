import { useForm, usePage } from '@inertiajs/react';
import {
    Alert,
    Button,
    Card,
    CardContent,
    CardHeader,
    Field,
    Input,
} from '@eduksx/ui';
import type { FormEvent } from 'react';
import PasskeyCard, { type Passkey } from '@/components/passkey-card';
import AppLayout from '@/layouts/app-layout';
import type { SharedProps } from '@/types/shared';

export default function Account({
    email,
    must_change: mustChange,
    passkeys,
}: {
    email: string;
    must_change: boolean;
    passkeys: Passkey[] | null;
}) {
    const user = usePage<SharedProps>().props.auth?.user;
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put('/konto/passwort', { onError: () => form.reset() });
    };
    const field = (
        key: 'current_password' | 'password' | 'password_confirmation',
        label: string,
        autoComplete: string,
        hint?: string,
    ) => (
        <Field label={label} hint={hint} error={form.errors[key]} required>
            <Input
                type="password"
                autoComplete={autoComplete}
                value={form.data[key]}
                onChange={(event) => form.setData(key, event.target.value)}
            />
        </Field>
    );

    return (
        <AppLayout title="Mein Konto" optimized>
            {mustChange ? (
                <Alert
                    variant="warning"
                    title="Bitte ein eigenes Passwort setzen"
                >
                    Das Startpasswort gilt nur für die erste Anmeldung. Danach
                    geht es weiter zum Kalender.
                </Alert>
            ) : null}
            <Card>
                <CardHeader title="Angaben" />
                <CardContent>
                    <dl className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[10rem_1fr]">
                        <dt className="text-muted-foreground">Name</dt>
                        <dd>{user?.name}</dd>
                        <dt className="text-muted-foreground">E-Mail</dt>
                        <dd className="break-all">{email}</dd>
                        <dt className="text-muted-foreground">Rolle</dt>
                        <dd>{user?.role}</dd>
                    </dl>
                </CardContent>
            </Card>
            <Card>
                <CardHeader
                    title="Passwort ändern"
                    description="Andere Geräte werden dabei abgemeldet."
                />
                <CardContent>
                    <form
                        onSubmit={submit}
                        className="flex max-w-md flex-col gap-4"
                    >
                        {field(
                            'current_password',
                            'Bisheriges Passwort',
                            'current-password',
                        )}
                        {field(
                            'password',
                            'Neues Passwort',
                            'new-password',
                            'Mindestens 12 Zeichen, am besten mehrere Wörter.',
                        )}
                        {field(
                            'password_confirmation',
                            'Neues Passwort wiederholen',
                            'new-password',
                        )}
                        <Button
                            type="submit"
                            className="w-fit"
                            loading={form.processing}
                        >
                            Passwort ändern
                        </Button>
                    </form>
                </CardContent>
            </Card>
            {passkeys && !mustChange ? (
                <PasskeyCard passkeys={passkeys} />
            ) : null}
        </AppLayout>
    );
}
