import { Link } from '@inertiajs/react';
import { buttonClasses } from '@eduksx/ui';
import AuthLayout from '@/layouts/auth-layout';

export default function ErrorPage({ status }: { status: number }) {
    return (
        <AuthLayout title="Seite nicht gefunden">
            <p>
                Diese Seite gibt es nicht oder nicht mehr. Vielleicht wurde der
                Termin gelöscht oder die Adresse ist unvollständig.
            </p>
            <p className="text-sm text-muted-foreground">Fehler {status}</p>
            <Link href="/" className={buttonClasses()}>
                Zur Übersicht
            </Link>
        </AuthLayout>
    );
}
