import { Link } from '@inertiajs/react';
import InfoLayout, { InfoSection, TEXT_LINK } from '@/layouts/info-layout';

export default function Imprint({ repository }: { repository: string }) {
    return (
        <InfoLayout title="Rechtliches" lead="Wer wofür verantwortlich ist.">
            <InfoSection id="betrieb" title="Betrieb">
                <p>
                    Verantwortlich für diese Instanz und ihre Inhalte ist die
                    Schule, die sie betreibt. Ihre Kontaktangaben stehen auf der
                    Website der Schule.
                </p>
            </InfoSection>
            <InfoSection id="programm" title="Programm">
                <p>
                    EduKSX-Planner ist freie Software unter der GNU Affero
                    General Public License, Version 3 oder neuer. Den Quellcode
                    der laufenden Version öffnet «Quellcode» in der Fusszeile;
                    das Projekt liegt auf{' '}
                    <a href={repository} className={TEXT_LINK}>
                        GitHub
                    </a>
                    . Das Programm kommt ohne Gewährleistung.
                </p>
                <p>
                    Verwendete Software Dritter nennt die Seite{' '}
                    <Link href="/lizenzen" className={TEXT_LINK}>
                        Lizenzen
                    </Link>
                    .
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
