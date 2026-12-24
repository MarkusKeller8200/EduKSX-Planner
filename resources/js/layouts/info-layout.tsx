import { Head, Link, usePage } from '@inertiajs/react';
import {
    AppHeader,
    buttonClasses,
    cn,
    PageHeader,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import HeaderTools from '@/components/header-tools';
import PlannerFooter from '@/components/planner-footer';
import { PUBLIC_PAGES } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/** Rahmen der öffentlichen Seiten (Hilfe, Datenschutz, Versionen …): ohne Anmeldung lesbar, ohne Angaben zur Schule. */
export default function InfoLayout({
    title,
    lead,
    children,
}: {
    title: string;
    lead: string;
    children: ReactNode;
}) {
    const { auth } = usePage<SharedProps>().props;
    const [view, setView] = useViewWidth();
    const [align] = useViewAlign();

    return (
        <div className="flex min-h-screen flex-col">
            <Head title={title} />
            <AppHeader product="Planner" homeUrl="/">
                <HeaderTools
                    commands={PUBLIC_PAGES.map(({ label, href }) => ({
                        label,
                        href,
                    }))}
                    view={view}
                    onViewChange={setView}
                />
                <Link
                    href="/"
                    className={buttonClasses({ variant: 'outline' })}
                >
                    {auth ? 'Zum Kalender' : 'Anmelden'}
                </Link>
            </AppHeader>
            <main
                id="inhalt"
                className={cn(
                    'flex w-full flex-1 flex-col gap-6 p-4 sm:p-6',
                    viewAlignClass(align, false),
                    viewWidthClass(view, true),
                )}
            >
                <PageHeader title={title} description={lead} />
                {children}
            </main>
            <PlannerFooter optimized />
        </div>
    );
}

/** Abschnitt mit Überschrift und Fliesstext in Lesebreite. */
export function InfoSection({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section
            aria-labelledby={id}
            className="flex max-w-prose scroll-mt-20 flex-col gap-3"
        >
            <h2 id={id} className="text-lg font-semibold">
                {title}
            </h2>
            {children}
        </section>
    );
}

export const TEXT_LINK =
    'rounded-sm underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

export const TEXT_LIST = 'flex list-disc flex-col gap-1 pl-5';
