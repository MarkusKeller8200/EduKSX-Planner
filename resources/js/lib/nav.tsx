import type { NavGroup, NavLink } from '@eduksx/ui';
import {
    CalendarDays,
    CalendarRange,
    KeyRound,
    LayoutDashboard,
    List,
    Rss,
    Settings,
    SlidersHorizontal,
    Trash2,
    Users,
} from '@eduksx/ui/lucide';

export type Can = Record<string, boolean> | undefined;

/**
 * Menü der Seitenleiste. Ein Eintrag erscheint nur mit dem Recht, das auch die Route verlangt (routes/web.php); geprüft
 * wird das Recht, nie der Rollenname.
 */
export function plannerNav(can: Can): NavGroup[] {
    const link = (ability: string, item: NavLink): NavLink[] =>
        can?.[ability] === true ? [item] : [];

    const groups: NavGroup[] = [
        {
            id: 'jahresplanung',
            label: 'Jahresplanung',
            short: 'Planung',
            icon: <CalendarDays aria-hidden />,
            color: 'var(--chart-1)',
            items: [
                ...link('calendar.read', {
                    id: 'uebersicht',
                    label: 'Übersicht',
                    href: '/',
                    icon: <LayoutDashboard aria-hidden />,
                }),
                ...link('calendar.read', {
                    id: 'kalender',
                    label: 'Kalender',
                    href: '/kalender',
                    icon: <CalendarDays aria-hidden />,
                }),
                ...link('calendar.read', {
                    id: 'schuljahre',
                    label: 'Schuljahre',
                    href: '/schuljahre',
                    icon: <CalendarRange aria-hidden />,
                }),
                ...link('calendar.read', {
                    id: 'abos',
                    label: 'Kalender-Abos',
                    href: '/abos',
                    icon: <Rss aria-hidden />,
                }),
                ...link('calendar.write', {
                    id: 'papierkorb',
                    label: 'Papierkorb',
                    href: '/termine/papierkorb',
                    icon: <Trash2 aria-hidden />,
                }),
            ],
        },
        {
            id: 'administration',
            label: 'Administration',
            short: 'Admin',
            icon: <Settings aria-hidden />,
            color: 'var(--muted-foreground)',
            items: [
                ...link('catalogs.admin', {
                    id: 'kataloge',
                    label: 'Kataloge',
                    href: '/admin/kataloge',
                    icon: <List aria-hidden />,
                }),
                ...link('users.manage', {
                    id: 'benutzer',
                    label: 'Benutzer',
                    href: '/admin/benutzer',
                    icon: <Users aria-hidden />,
                }),
                ...link('service_accounts.manage', {
                    id: 'servicekonten',
                    label: 'Servicekonten',
                    href: '/admin/servicekonten',
                    icon: <KeyRound aria-hidden />,
                }),
                ...link('settings.write', {
                    id: 'einstellungen',
                    label: 'Einstellungen',
                    href: '/admin/einstellungen',
                    icon: <SlidersHorizontal aria-hidden />,
                }),
            ],
        },
    ];

    return groups.filter((group) => (group.items ?? []).length > 0);
}

/** Eintrag zur Adresse: genau gleich, sonst der längste Anfang (`/termine/…` gehört zum Kalender). */
export function currentNav(
    groups: NavGroup[],
    path: string,
): { group: NavGroup; link: NavLink } | null {
    const target =
        path.startsWith('/termine/') && path !== '/termine/papierkorb'
            ? '/kalender'
            : path;
    let best: { group: NavGroup; link: NavLink } | null = null;
    for (const group of groups) {
        for (const link of group.items ?? []) {
            const href = link.href ?? '';
            const hit =
                target === href ||
                (href !== '/' && target.startsWith(`${href}/`));
            if (hit && href.length > (best?.link.href?.length ?? 0)) {
                best = { group, link };
            }
        }
    }

    return best;
}

export type PublicPage = { label: string; href: string; description: string };

export const PUBLIC_PAGES: PublicPage[] = [
    {
        label: 'Hilfe',
        href: '/hilfe',
        description: 'Erste Schritte und häufige Fragen',
    },
    {
        label: 'Datenschutz',
        href: '/datenschutz',
        description: 'Welche Daten das Modul bearbeitet und wie lange',
    },
    {
        label: 'Barrierefreiheit',
        href: '/barrierefreiheit',
        description: 'Stand und Kontakt bei Hindernissen',
    },
    {
        label: 'Hinweise zu KI',
        href: '/ki-hinweise',
        description: 'Wie KI bei der Entwicklung eingesetzt wird',
    },
    {
        label: 'Entwicklung',
        href: '/entwickler',
        description: 'Quellcode, Aufbau und Mitarbeit',
    },
    {
        label: 'Schnittstelle',
        href: '/api/docs',
        description: 'REST-API für andere Module',
    },
    {
        label: 'Versionen',
        href: '/versionen',
        description: 'Was sich mit jeder Version geändert hat',
    },
    {
        label: 'Lizenzen',
        href: '/lizenzen',
        description: 'Verwendete Software Dritter',
    },
    {
        label: 'Rechtliches',
        href: '/rechtliches',
        description: 'Nutzung, Lizenz des Programms und der Daten',
    },
    {
        label: 'Impressum',
        href: '/impressum',
        description: 'Wer diese Instanz betreibt',
    },
    {
        label: 'Sitemap',
        href: '/sitemap',
        description: 'Alle Seiten auf einen Blick',
    },
];
