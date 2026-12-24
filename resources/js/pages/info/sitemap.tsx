import { Link, usePage } from '@inertiajs/react';
import InfoLayout, { TEXT_LINK } from '@/layouts/info-layout';
import { plannerNav, PUBLIC_PAGES } from '@/lib/nav';
import type { SharedProps } from '@/types/shared';

/** Alle Seiten, die die Person mit ihren Rechten öffnen darf; ohne Anmeldung nur die öffentlichen. */
export default function Sitemap() {
    const { auth } = usePage<SharedProps>().props;
    const sections = [
        ...plannerNav(auth?.can).map((group) => ({
            title: group.label,
            pages: (group.items ?? []).map((link) => ({
                label: link.label,
                href: link.href ?? '/',
                description: '',
            })),
        })),
        ...(auth
            ? [
                  {
                      title: 'Konto',
                      pages: [
                          {
                              label: 'Mein Konto',
                              href: '/konto',
                              description: 'Angaben und Passwort',
                          },
                      ],
                  },
              ]
            : [
                  {
                      title: 'Zugang',
                      pages: [
                          {
                              label: 'Anmelden',
                              href: '/anmelden',
                              description: '',
                          },
                      ],
                  },
              ]),
        { title: 'Informationen', pages: PUBLIC_PAGES },
    ];

    return (
        <InfoLayout
            title="Sitemap"
            lead={
                auth
                    ? 'Alle Seiten, die Sie mit Ihren Rechten öffnen können.'
                    : 'Alle öffentlichen Seiten.'
            }
        >
            <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                {sections.map((section) => (
                    <section key={section.title} aria-label={section.title}>
                        <h2 className="mb-2 text-lg font-semibold">
                            {section.title}
                        </h2>
                        <ul className="flex flex-col gap-2">
                            {section.pages.map((page) => (
                                <li key={page.href}>
                                    <Link
                                        href={page.href}
                                        className={TEXT_LINK}
                                    >
                                        {page.label}
                                    </Link>
                                    {page.description ? (
                                        <p className="text-sm text-muted-foreground">
                                            {page.description}
                                        </p>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </InfoLayout>
    );
}
