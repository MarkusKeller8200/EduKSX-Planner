import { Link } from '@inertiajs/react';
import { Alert, Button, buttonClasses } from '@eduksx/ui';
import { useState } from 'react';
import AuthLayout from '@/layouts/auth-layout';

export default function RecoveryCodes({
    codes,
    next,
}: {
    codes: string[];
    next: string;
}) {
    const [message, setMessage] = useState('');

    const copy = async (): Promise<void> => {
        try {
            await navigator.clipboard.writeText(codes.join('\n'));
            setMessage('Kopiert.');
        } catch {
            // ohne https sperren Browser die Zwischenablage
            setMessage('Kopieren geht hier nicht. Bitte von Hand abschreiben.');
        }
    };

    return (
        <AuthLayout title="Wiederherstellungscodes">
            <Alert variant="warning">
                Diese Codes erscheinen nur jetzt. Mit jedem können Sie sich
                einmal ohne Handy anmelden. Bewahren Sie sie sicher auf, zum
                Beispiel im Passwortmanager.
            </Alert>
            <ul
                className="grid grid-cols-2 gap-2 rounded-md bg-muted p-4 font-mono text-sm"
                translate="no"
            >
                {codes.map((code) => (
                    <li key={code}>{code}</li>
                ))}
            </ul>
            <div className="flex flex-wrap items-center gap-3">
                <Button variant="outline" onClick={() => void copy()}>
                    Kopieren
                </Button>
                <Link href={next} className={buttonClasses()}>
                    Ich habe die Codes gesichert
                </Link>
                <span
                    aria-live="polite"
                    className="text-sm text-muted-foreground"
                >
                    {message}
                </span>
            </div>
        </AuthLayout>
    );
}
