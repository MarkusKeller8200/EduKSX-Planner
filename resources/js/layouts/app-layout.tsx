import { Head, router, usePage } from '@inertiajs/react';
import {
    Alert,
    BrandWordmark,
    Breadcrumbs,
    cn,
    EduksxIcon,
    PageHeader,
    SidebarLayout,
    SideNav,
    SideNavHeader,
    SideNavUser,
    SideNavVersion,
    useSidebar,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import type { ReactNode } from 'react';
import HeaderTools from '@/components/header-tools';
import type { Command } from '@/components/header-tools';
import InertiaLinks from '@/components/inertia-links';
import PlannerFooter from '@/components/planner-footer';
import { stageLabel } from '@/lib/app-stage';
import { FOCUS_RING } from '@/lib/focus';
import { currentNav, plannerNav } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/** Rahmen der angemeldeten Seiten: Seitenleiste nach Rechten, Pfad, Werkzeuge, Seitentitel und Fusszeile. */
export default function AppLayout({
    title,
    description,
    actions,
    optimized = false,
    children,
}: {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
    /** Formulare und Detailseiten bleiben auch bei «Breit» in Lesebreite */
    optimized?: boolean;
    children: ReactNode;
}) {
    const page = usePage<SharedProps>();
    const { auth, flash, footer, school } = page.props;
    const [view, setView] = useViewWidth();
    const [align] = useViewAlign();
    const groups = plannerNav(auth?.can);
    const path = page.url.split('?')[0] ?? '/';
    const current = currentNav(groups, path);
    const stage = stageLabel(footer.stage);
    const commands: Command[] = [
        ...(auth?.can['calendar.write']
            ? [
                  {
                      label: 'Neuer Termin',
                      href: '/termine/neu',
                      group: 'Aktionen',
                  },
              ]
            : []),
        ...groups.flatMap((group) =>
            (group.items ?? []).map((link) => ({
                label: link.label,
                href: link.href ?? '/',
                hint: group.label,
            })),
        ),
        { label: 'Hilfe', href: '/hilfe' },
        { label: 'Mein Konto', href: '/konto' },
    ];

    return (
        <>
            <Head title={title} />
            {/* vor der Seitenleiste, damit die Tastatur das Menü überspringen kann (WCAG 2.4.1) */}
            <a
                href="#inhalt"
                className={cn(
                    'sr-only bg-background text-sm focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-(--layer-dialog) focus:px-3 focus:py-2 focus:shadow-md',
                    FOCUS_RING,
                )}
            >
                Zum Inhalt springen
            </a>
            <SidebarLayout
                sheetTitle="Menü"
                header={
                    <InertiaLinks>
                        <SideNavHeader
                            brand={
                                <BrandWordmark
                                    brand="education"
                                    suffix="Planner"
                                />
                            }
                            mark={<EduksxIcon name="planner" size={28} />}
                            organization={school || undefined}
                            homeHref="/"
                        />
                    </InertiaLinks>
                }
                nav={
                    <InertiaLinks>
                        <SideNav
                            groups={groups}
                            current={current?.link.id}
                            variant="flaeche"
                            storageKey="planner"
                        />
                    </InertiaLinks>
                }
                footer={
                    <>
                        <SideNavVersion
                            version={footer.version}
                            build={footer.build ?? undefined}
                            stage={stage}
                            href={footer.versionHref}
                        />
                        {auth ? (
                            <SideNavUser
                                name={auth.user.name}
                                detail={auth.user.role}
                                items={[
                                    {
                                        id: 'konto',
                                        label: 'Mein Konto',
                                        onSelect: () => router.visit('/konto'),
                                    },
                                    {
                                        id: 'hilfe',
                                        label: 'Hilfe',
                                        onSelect: () => router.visit('/hilfe'),
                                    },
                                    {
                                        id: 'abmelden',
                                        label: 'Abmelden',
                                        separatorBefore: true,
                                        onSelect: () =>
                                            router.post('/abmelden'),
                                    },
                                ]}
                            />
                        ) : null}
                    </>
                }
                topbar={
                    <div className="flex min-h-9 items-center justify-between gap-2">
                        <InertiaLinks className="min-w-0">
                            <Trail
                                group={current?.group.label}
                                link={current?.link}
                                title={title}
                                exact={current?.link.href === path}
                            />
                        </InertiaLinks>
                        <div className="flex shrink-0 items-center gap-2">
                            <HeaderTools
                                commands={commands}
                                view={view}
                                onViewChange={setView}
                                sideNav
                            />
                        </div>
                    </div>
                }
            >
                <div className="flex min-h-[calc(100dvh-3.25rem)] flex-col">
                    <main
                        id="inhalt"
                        tabIndex={-1}
                        className={cn(
                            'flex w-full flex-1 flex-col gap-6 p-4 outline-none sm:p-6',
                            viewAlignClass(align, true),
                            viewWidthClass(view, optimized),
                        )}
                    >
                        <PageHeader
                            title={title}
                            description={description}
                            actions={actions}
                        />
                        {flash.status ? (
                            <Alert variant="success" announce>
                                {flash.status}
                            </Alert>
                        ) : null}
                        {children}
                    </main>
                    <PlannerFooter sideNav optimized={optimized} />
                </div>
            </SidebarLayout>
        </>
    );
}

/** Pfad: Gruppe › Eintrag › Seite. Der erste Eintrag öffnet das Menü. */
function Trail({
    group,
    link,
    title,
    exact,
}: {
    group?: string;
    link?: { label: string; href?: string };
    title: string;
    exact: boolean;
}) {
    const sidebar = useSidebar();
    const items = [
        ...(group ? [{ label: group }] : []),
        ...(link
            ? [
                  exact
                      ? { label: link.label }
                      : { label: link.label, href: link.href },
              ]
            : []),
        ...(exact ? [] : [{ label: title }]),
    ];
    const openMenu = (): void => {
        if (sidebar?.sheet) {
            sidebar.setOpenSheet(true);
        } else if (sidebar?.collapsed) {
            sidebar.setCollapsed(false);
        } else {
            document
                .querySelector<HTMLElement>(
                    '[data-slot="sidebar-nav"] [aria-current="page"], [data-slot="sidebar-nav"] a',
                )
                ?.focus();
        }
    };

    return (
        <Breadcrumbs
            items={
                sidebar?.mobile && items.length > 1 ? items.slice(-1) : items
            }
            onMenu={openMenu}
        />
    );
}
