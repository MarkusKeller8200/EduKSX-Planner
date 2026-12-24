import { useForm } from '@inertiajs/react';
import { Alert, Button, Field, Input } from '@eduksx/ui';
import type { FormEvent } from 'react';
import AuthLayout from '@/layouts/auth-layout';

export default function Login({ enabled }: { enabled: boolean }) {
    const form = useForm({ email: '', password: '' });
    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post('/anmelden', { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Anmelden">
            {enabled ? (
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <Field label="E-Mail" error={form.errors.email} required>
                        <Input
                            type="email"
                            autoComplete="username"
                            autoFocus
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Passwort"
                        error={form.errors.password}
                        required
                    >
                        <Input
                            type="password"
                            autoComplete="current-password"
                            value={form.data.password}
                            onChange={(event) =>
                                form.setData('password', event.target.value)
                            }
                        />
                    </Field>
                    <Button type="submit" loading={form.processing}>
                        Weiter
                    </Button>
                    <p className="text-sm text-muted-foreground">
                        Passwort oder Handy verloren? Die Administration Ihrer
                        Schule setzt den Zugang zurück.
                    </p>
                </form>
            ) : (
                <Alert variant="warning">
                    Die Anmeldung mit lokalen Konten ist ausgeschaltet. Bitte
                    wenden Sie sich an die Administration.
                </Alert>
            )}
        </AuthLayout>
    );
}
