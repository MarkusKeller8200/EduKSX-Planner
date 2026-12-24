import { Link } from '@inertiajs/react';
import InfoLayout, { InfoSection, TEXT_LINK } from '@/layouts/info-layout';

export default function Legal({ repository }: { repository: string }) {
    return (
        <InfoLayout
            title="Rechtliches"
            lead="Was für die Nutzung, das Programm und die Daten gilt."
        >
            <InfoSection id="nutzung" title="Nutzung">
                <p>
                    Verantwortlich für diese Instanz und ihre Inhalte ist die
                    Stelle im{' '}
                    <Link href="/impressum" className={TEXT_LINK}>
                        Impressum
                    </Link>
                    . Sie bestimmt, wer ein Konto erhält und wofür das Programm
                    eingesetzt wird.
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
            <InfoSection id="daten" title="Datenlizenz">
                <p>
                    Die Termine und Angaben in dieser Instanz sind nicht zur
                    Weiternutzung freigegeben. Sie gehören der Schule.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
