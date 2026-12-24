import CodeForm from '@/components/code-form';
import AuthLayout from '@/layouts/auth-layout';

export default function TwoFactorChallenge({ account }: { account: string }) {
    return (
        <AuthLayout title="Code eingeben">
            <p className="text-sm">
                Zweiter Schritt für{' '}
                <span className="font-medium break-all">{account}</span>: den
                aktuellen Code aus der Authenticator-App eingeben.
            </p>
            <CodeForm
                action="/anmelden/code"
                hint="Ohne Handy: einer Ihrer Wiederherstellungscodes."
            />
        </AuthLayout>
    );
}
