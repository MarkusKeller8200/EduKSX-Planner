import { Head, usePage } from '@inertiajs/react';
import { Alert, BrandWordmark } from '@eduksx/ui';
import type { ReactNode } from 'react';
import PlannerFooter from '@/components/planner-footer';
import type { SharedProps } from '@/types/shared';

/** Schlanker Rahmen für Anmeldung und zweiten Faktor. */
export default function AuthLayout({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    const { flash } = usePage<SharedProps>().props;

    return (
        <div className="flex min-h-screen flex-col">
            <Head title={title} />
            <main className="mx-auto flex w-full max-w-md flex-1 flex-col gap-6 p-6 pt-12">
                <p>
                    <BrandWordmark brand="education" suffix="Planner" />
                </p>
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                {flash.status ? (
                    <Alert variant="info" announce>
                        {flash.status}
                    </Alert>
                ) : null}
                {children}
            </main>
            <PlannerFooter centered />
        </div>
    );
}
