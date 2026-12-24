import CodeForm from '@/components/code-form';
import AuthLayout from '@/layouts/auth-layout';
import { TEXT_LINK } from '@/layouts/info-layout';

/** Erste Anmeldung: zweiten Faktor einrichten (Pflicht für alle Konten). */
export default function TwoFactorSetup({
    account,
    secret,
    uri,
}: {
    account: string;
    secret: string;
    uri: string;
}) {
    return (
        <AuthLayout title="Zweiten Faktor einrichten">
            <p className="text-sm">
                Die Anmeldung braucht neben dem Passwort einen Code vom Handy.
                Richten Sie ihn einmal für{' '}
                <span className="font-medium break-all">{account}</span> ein.
            </p>
            <ol className="flex list-decimal flex-col gap-4 pl-5 text-sm">
                <li>
                    In einer Authenticator-App (z. B. Microsoft Authenticator,
                    Google Authenticator oder Bitwarden) ein Konto hinzufügen,
                    «Schlüssel eingeben» wählen und diesen Schlüssel eintippen
                    (Typ: zeitbasiert):
                    <p
                        className="mt-2 rounded-md bg-muted px-3 py-2 font-mono text-base tracking-wider break-words"
                        translate="no"
                    >
                        {secret}
                    </p>
                    <p className="mt-2">
                        Sind Sie am Handy?{' '}
                        <a href={uri} className={TEXT_LINK}>
                            Direkt in der App öffnen
                        </a>
                    </p>
                </li>
                <li>Den sechsstelligen Code aus der App hier eingeben:</li>
            </ol>
            <CodeForm action="/anmelden/einrichten" numeric />
        </AuthLayout>
    );
}
