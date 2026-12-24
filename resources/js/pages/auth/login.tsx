import { router } from '@inertiajs/react';
import { Alert, LoginForm, type LoginValues } from '@eduksx/ui';
import AuthLayout from '@/layouts/auth-layout';

/** Meldet an; bei einem Fehler kommt die Meldung des Servers zurück, sonst folgt der zweite Faktor. */
const signIn = ({ benutzer, passwort }: LoginValues) =>
    new Promise<string | void>((resolve) => {
        let message: string | undefined;
        router.post(
            '/anmelden',
            { email: benutzer, password: passwort },
            {
                onError: (errors) => {
                    message = Object.values(errors)[0];
                },
                onFinish: () => resolve(message),
            },
        );
    });

export default function Login({ enabled }: { enabled: boolean }) {
    return (
        <AuthLayout
            title="Anmelden"
            description="Mit dem Konto, das Sie von der Administration Ihrer Schule erhalten haben."
            hint={
                enabled
                    ? 'Passwort oder Handy verloren? Die Administration Ihrer Schule setzt den Zugang zurück.'
                    : undefined
            }
        >
            {enabled ? (
                <LoginForm
                    onSubmit={signIn}
                    userLabel="E-Mail"
                    submitLabel="Weiter"
                />
            ) : (
                <Alert variant="warning">
                    Die Anmeldung mit lokalen Konten ist ausgeschaltet. Bitte
                    wenden Sie sich an die Administration.
                </Alert>
            )}
        </AuthLayout>
    );
}
