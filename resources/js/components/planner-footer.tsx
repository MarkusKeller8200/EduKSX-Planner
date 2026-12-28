import { usePage } from '@inertiajs/react';
import {
    AppFooter,
    useViewAlign,
    useViewWidth,
    viewAlignClass,
    viewWidthClass,
} from '@eduksx/ui';
import { stageLabel } from '@/lib/app-stage';
import type { SharedProps } from '@/types/shared';

/**
 * Fusszeile aller Seiten: Version, Pflichtlinks (MV8 W1 bis W13) und Quellcode; gleiche Breite wie der Inhalt. Links nach
 * aussen sind Einstellungen der Instanz; ohne Adresse entfällt der Link.
 */
export default function PlannerFooter({
    sideNav = false,
    centered = false,
    optimized = false,
}: {
    /** Layout mit Seitenleiste: «Automatisch» richtet links aus */
    sideNav?: boolean;
    /** immer zentriert, wie der Inhalt der Anmeldeseiten */
    centered?: boolean;
    optimized?: boolean;
}) {
    const { footer } = usePage<SharedProps>().props;
    const [view] = useViewWidth();
    const [align] = useViewAlign();

    return (
        <AppFooter
            version={footer.version}
            stage={stageLabel(footer.stage) ?? 'stabil'}
            build={footer.build ?? undefined}
            versionHref={footer.versionHref}
            helpHref={footer.helpHref}
            privacyHref={footer.privacyHref}
            legalHref={footer.legalHref}
            imprintHref="/impressum"
            apiHref="/api/docs"
            developerHref="/entwickler"
            aiHref="/ki-hinweise"
            dataLicense="Daten nicht freigegeben"
            dataLicenseUrl="/rechtliches#daten"
            pagesUrl={footer.projectPageUrl ?? undefined}
            sponsorUrl={footer.sponsorUrl ?? undefined}
            sourceUrl={footer.sourceUrl}
            issuesUrl={footer.issuesUrl ?? undefined}
            links={[
                { label: 'Barrierefreiheit', href: '/barrierefreiheit' },
                { label: 'Sitemap', href: '/sitemap' },
            ]}
            widthClassName={viewWidthClass(view, optimized)}
            alignClassName={
                centered ? 'mx-auto' : viewAlignClass(align, sideNav)
            }
        />
    );
}
