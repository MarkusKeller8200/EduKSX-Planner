import { usePage } from '@inertiajs/react';
import { Card, CardContent, EmptyState, formatDayShort } from '@eduksx/ui';
import InfoLayout, { TEXT_LIST } from '@/layouts/info-layout';
import type { SharedProps } from '@/types/shared';

type Release = {
    version: string;
    date: string | null;
    sections: { title: string; entries: string[] }[];
};

export default function Versions({ releases }: { releases: Release[] }) {
    const { footer } = usePage<SharedProps>().props;
    const shown = releases.filter((release) => release.sections.length > 0);

    return (
        <InfoLayout
            title="Versionen"
            lead={`Diese Instanz läuft mit Version ${footer.version}${footer.build ? ` (Build ${footer.build})` : ''}.`}
        >
            {shown.length === 0 ? (
                <Card>
                    <CardContent>
                        <EmptyState title="Noch keine Einträge" />
                    </CardContent>
                </Card>
            ) : null}
            {shown.map((release) => (
                <section
                    key={release.version}
                    aria-label={`Version ${release.version}`}
                    className="flex max-w-prose flex-col gap-3"
                >
                    <h2 className="text-lg font-semibold">
                        {release.version}
                        {release.date ? (
                            <span className="font-normal text-muted-foreground">
                                {' '}
                                ·{' '}
                                {/^\d{4}-\d{2}-\d{2}$/.test(release.date)
                                    ? formatDayShort(release.date)
                                    : release.date}
                            </span>
                        ) : null}
                    </h2>
                    {release.sections.map((section) => (
                        <div key={section.title}>
                            {section.title ? (
                                <h3 className="mb-1 font-medium">
                                    {section.title}
                                </h3>
                            ) : null}
                            <ul className={TEXT_LIST}>
                                {section.entries.map((entry) => (
                                    <li key={entry}>{entry}</li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </section>
            ))}
        </InfoLayout>
    );
}
