import { router } from '@inertiajs/react';
import {
    Alert,
    AlertDialog,
    Button,
    Card,
    CardContent,
    CardHeader,
    Dialog,
    Field,
    formatDayShort,
    Input,
} from '@eduksx/ui';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { createPasskey, PasskeyError, passkeysSupported } from '@/lib/passkey';

export type Passkey = {
    id: string;
    label: string;
    synced: boolean;
    created_on: string;
    last_used_on: string | null;
};

/** Eigene Passkeys einrichten und entfernen (KONZEPT-ANMELDUNG §3a). */
export default function PasskeyCard({ passkeys }: { passkeys: Passkey[] }) {
    const [adding, setAdding] = useState(false);
    const [removing, setRemoving] = useState<Passkey | null>(null);
    const supported = passkeysSupported();

    return (
        <Card>
            <CardHeader
                title="Passkeys"
                description="Mit einem Passkey melden Sie sich per Fingerabdruck, Gesicht oder PIN Ihres Geräts an, ohne Passwort und Code."
            />
            <CardContent className="flex flex-col gap-4">
                {passkeys.length > 0 ? (
                    <ul className="divide-y divide-border text-sm">
                        {passkeys.map((passkey) => (
                            <li
                                key={passkey.id}
                                className="flex flex-wrap items-center justify-between gap-2 py-2"
                            >
                                <div>
                                    <p className="font-medium">
                                        {passkey.label}
                                    </p>
                                    <p className="text-muted-foreground">
                                        eingerichtet am{' '}
                                        {formatDayShort(passkey.created_on)}
                                        {passkey.last_used_on
                                            ? `, zuletzt benutzt am ${formatDayShort(passkey.last_used_on)}`
                                            : ', noch nicht benutzt'}
                                    </p>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    aria-label={`Passkey entfernen: ${passkey.label}`}
                                    onClick={() => setRemoving(passkey)}
                                >
                                    Entfernen
                                </Button>
                            </li>
                        ))}
                    </ul>
                ) : null}
                <p className="text-sm text-muted-foreground">
                    Fingerabdruck und Gesicht bleiben auf dem Gerät; der Planner
                    erfährt nur, dass die Prüfung gelungen ist. Je nach Gerät
                    liegt der Passkey zusätzlich im Konto bei Apple, Google oder
                    Microsoft. Richten Sie auf gemeinsam genutzten Geräten
                    keinen Passkey ein.
                </p>
                {supported ? (
                    <Button
                        className="w-fit"
                        variant="outline"
                        onClick={() => setAdding(true)}
                    >
                        Passkey einrichten
                    </Button>
                ) : (
                    <Alert variant="info">
                        Dieser Browser unterstützt Passkeys nicht. Mit einer
                        aktuellen Version klappt es.
                    </Alert>
                )}
            </CardContent>
            {adding ? <AddDialog onClose={() => setAdding(false)} /> : null}
            <AlertDialog
                open={removing !== null}
                onOpenChange={(open) => (open ? undefined : setRemoving(null))}
                title={`Passkey «${removing?.label ?? ''}» entfernen?`}
                description="Damit können Sie sich danach nicht mehr anmelden. Passwort und Code gelten weiter."
                confirmLabel="Entfernen"
                onConfirm={() =>
                    router.delete(`/konto/passkeys/${removing?.id}`, {
                        preserveScroll: true,
                    })
                }
            />
        </Card>
    );
}

function AddDialog({ onClose }: { onClose: () => void }) {
    const [label, setLabel] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const submit = async (event: FormEvent): Promise<void> => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        try {
            const response = await createPasskey(password);
            router.post(
                '/konto/passkeys',
                { label, response },
                {
                    preserveScroll: true,
                    onSuccess: onClose,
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
        <Dialog
            open
            onOpenChange={(open) => (open ? undefined : onClose())}
            title="Passkey einrichten"
            footer={
                <>
                    <Button variant="outline" onClick={onClose}>
                        Abbrechen
                    </Button>
                    <Button type="submit" form="passkey" loading={busy}>
                        Weiter
                    </Button>
                </>
            }
        >
            <form
                id="passkey"
                onSubmit={(event) => void submit(event)}
                className="flex flex-col gap-4"
            >
                {error ? (
                    <Alert variant="destructive" announce>
                        {error}
                    </Alert>
                ) : null}
                <Field
                    label="Bezeichnung"
                    hint="damit Sie das Gerät wiedererkennen, z. B. «Laptop Schule»"
                    required
                >
                    <Input
                        value={label}
                        maxLength={40}
                        autoComplete="off"
                        onChange={(event) => setLabel(event.target.value)}
                    />
                </Field>
                <Field label="Passwort" hint="zur Bestätigung" required>
                    <Input
                        type="password"
                        value={password}
                        autoComplete="current-password"
                        onChange={(event) => setPassword(event.target.value)}
                    />
                </Field>
            </form>
        </Dialog>
    );
}
