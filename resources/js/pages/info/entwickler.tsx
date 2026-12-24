import { Link } from '@inertiajs/react';
import InfoLayout, {
    InfoSection,
    TEXT_LINK,
    TEXT_LIST,
} from '@/layouts/info-layout';

export default function Developers({ repository }: { repository: string }) {
    const doc = (path: string, label: string) => (
        <a href={`${repository}/blob/main/${path}`} className={TEXT_LINK}>
            {label}
        </a>
    );

    return (
        <InfoLayout
            title="Entwicklung"
            lead="Der Planner ist freie Software (AGPL-3.0) und ein Modul von EduKSX."
        >
            <InfoSection id="aufbau" title="Aufbau">
                <p>
                    Laravel, Inertia und React mit PostgreSQL. Anmeldung,
                    Rechte, Protokolle und Schnittstellenregeln kommen aus
                    EduKSX-Core, die Oberfläche aus EduKSX-UI.
                </p>
                <ul className={TEXT_LIST}>
                    <li>
                        <a href={repository} className={TEXT_LINK}>
                            Quellcode auf GitHub
                        </a>
                    </li>
                    <li>
                        {doc('docs/KONZEPT-PLANNER.md', 'Konzept des Moduls')}
                    </li>
                    <li>{doc('docs/ROLLEN-RECHTE.md', 'Rollen und Rechte')}</li>
                    <li>{doc('CONTRIBUTING.md', 'Mitarbeiten')}</li>
                </ul>
            </InfoSection>
            <InfoSection id="schnittstelle" title="Schnittstelle">
                <p>
                    Andere Module lesen und schreiben über die REST-API mit
                    einem Servicekonto. Alle Endpunkte stehen unter{' '}
                    <Link href="/api/docs" className={TEXT_LINK}>
                        Schnittstelle
                    </Link>
                    , maschinenlesbar in der{' '}
                    <a href="/openapi/planner-v1.json" className={TEXT_LINK}>
                        OpenAPI-Beschreibung
                    </a>
                    .
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
