import { Head, usePage } from '@inertiajs/react';
import { Alert, AuthLayout as AuthFrame } from '@eduksx/ui';
import type { ReactNode } from 'react';
import PlannerFooter from '@/components/planner-footer';
import type { SharedProps } from '@/types/shared';

/** Rahmen für Anmeldung und zweiten Faktor: `AuthLayout` aus @eduksx/ui mit Fusszeile. */
export default function AuthLayout({
    title,
    description,
    hint,
    children,
}: {
    title: string;
    description?: string;
    /** Hinweis unter dem Formular */
    hint?: string;
    children: ReactNode;
}) {
    const { flash } = usePage<SharedProps>().props;

    return (
        <div className="flex min-h-svh flex-col">
            <Head title={title} />
            <main className="flex flex-1 flex-col">
                <AuthFrame
                    brand="education"
                    suffix="Planner"
                    title={title}
                    description={description}
                    footer={hint}
                    className="min-h-0 flex-1"
                >
                    <div className="flex flex-col gap-6">
                        {flash.status ? (
                            <Alert variant="info" announce>
                                {flash.status}
                            </Alert>
                        ) : null}
                        {children}
                    </div>
                </AuthFrame>
            </main>
            <PlannerFooter centered />
        </div>
    );
}
