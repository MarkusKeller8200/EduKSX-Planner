import { router } from '@inertiajs/react';
import { Alert, Button, LoginForm, type LoginValues } from '@eduksx/ui';
import { KeyRound } from '@eduksx/ui/lucide';
import { useState } from 'react';
import AuthLayout from '@/layouts/auth-layout';
import {
    PasskeyError,
    passkeysSupported,
    signInWithPasskey,
} from '@/lib/passkey';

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

export default function Login({
    enabled,
    passkeys,
}: {
    enabled: boolean;
    passkeys: boolean;
}) {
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
                <>
                    <LoginForm
                        onSubmit={signIn}
                        userLabel="E-Mail"
                        submitLabel="Weiter"
                    />
                    {passkeys && passkeysSupported() ? <PasskeyLogin /> : null}
                </>
            ) : (
                <Alert variant="warning">
                    Die Anmeldung mit lokalen Konten ist ausgeschaltet. Bitte
                    wenden Sie sich an die Administration.
                </Alert>
            )}
        </AuthLayout>
    );
}

function PasskeyLogin() {
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const start = async (): Promise<void> => {
        setBusy(true);
        setError(null);
        try {
            const response = await signInWithPasskey();
            router.post(
                '/anmelden/passkey',
                { response },
                {
                    onError: (errors) =>
                        setError(Object.values(errors)[0] ?? null),
                    onFinish: () => setBusy(false),
                },
            );
        } catch (reason) {
            setError(
                reason instanceof PasskeyError
                    ? reason.message
                    : 'Keine Verbindung. Bitte nochmals versuchen.',
            );
            setBusy(false);
        }
    };

    return (
        <div className="flex flex-col gap-4 border-t border-border pt-6">
            {error ? (
                <Alert variant="destructive" announce>
                    {error}
                </Alert>
            ) : null}
            <Button
                variant="outline"
                icon={<KeyRound aria-hidden />}
                loading={busy}
                onClick={() => void start()}
            >
                Mit Passkey anmelden
            </Button>
        </div>
    );
}
