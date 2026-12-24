import { Link } from '@inertiajs/react';
import InfoLayout, {
    InfoSection,
    TEXT_LINK,
    TEXT_LIST,
} from '@/layouts/info-layout';

export default function Help() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="Der Planner führt den Jahreskalender der Schule. Ein Termin wird einmal mit einer Regel erfasst und erscheint danach jedes Jahr am richtigen Tag."
        >
            <InfoSection
                id="start"
                title="In drei Schritten zum Jahreskalender"
            >
                <ol className="flex list-decimal flex-col gap-2 pl-5">
                    <li>
                        <strong>Schuljahr erfassen:</strong> erster und letzter
                        Schultag, Semester, Ferien und freie Tage. Das nächste
                        Schuljahr schlägt das Programm aus dem letzten vor.
                    </li>
                    <li>
                        <strong>Termine anlegen:</strong> Titel, Bereich und
                        Regel wählen, zum Beispiel «Kalenderwoche 22» oder «zwei
                        Wochen vor den Herbstferien». Die Vorschau zeigt sofort
                        die nächsten Daten.
                    </li>
                    <li>
                        <strong>Dranbleiben:</strong> Die Übersicht zeigt, was
                        überfällig ist und was demnächst kommt. «Erledigt» gilt
                        nur für dieses eine Mal; nächstes Jahr ist der Termin
                        wieder offen.
                    </li>
                </ol>
            </InfoSection>
            <InfoSection id="ansichten" title="Ansichten des Kalenders">
                <ul className={TEXT_LIST}>
                    <li>
                        <strong>Zeitleiste:</strong> das ganze Jahr nach
                        Bereichen und Kalenderwochen, mit Ferien im Hintergrund.
                    </li>
                    <li>
                        <strong>Kalender:</strong> Jahr, Monat, Woche und Tag.
                    </li>
                    <li>
                        <strong>Liste und Quartale:</strong> alle Termine mit
                        Regel, Zuständigen und Zustand. Am besten für
                        Bildschirmleser.
                    </li>
                </ul>
                <p>
                    Filter und Zeitraum stehen in der Adresse der Seite. Eine
                    Ansicht lässt sich so als Lesezeichen speichern oder
                    weitergeben.
                </p>
            </InfoSection>
            <InfoSection id="regeln" title="Fragen zu den Regeln">
                <dl className="flex flex-col gap-3">
                    <Question title="Der Termin fällt in die Ferien. Was passiert?">
                        Das legen Sie beim Termin fest: Datum beibehalten, auf
                        den letzten Schultag davor, auf den ersten Schultag
                        danach oder auslassen.
                    </Question>
                    <Question title="Warum erscheint ein Termin im nächsten Jahr nicht?">
                        Regeln wie «Schuljahresende» oder «Beginn Sportferien»
                        brauchen das passende Schuljahr. Erfassen Sie es unter
                        «Schuljahre»; der Termin erscheint danach von selbst.
                    </Question>
                    <Question title="Was bedeuten die Buchstaben bei den Rollen?">
                        A führt aus, E entscheidet, V verantwortet, M wirkt mit.
                    </Question>
                    <Question title="Warum wird eine Sitzung nie überfällig?">
                        Überfällig werden nur Aufgaben und Fristen, die beim
                        Erfassen noch bevorstanden. Sitzungen, Konvente, Anlässe
                        und tägliche oder wöchentliche Serien gehen einfach
                        vorbei.
                    </Question>
                    <Question title="Sind Feiertage schon drin?">
                        Ja, die gesetzlichen Feiertage im Kanton Zürich rechnet
                        das Programm selbst. Örtliche Feiertage und freie Tage
                        gehören zum Schuljahr.
                    </Question>
                </dl>
            </InfoSection>
            <InfoSection
                id="abo"
                title="Kalender auf dem Handy oder in Outlook"
            >
                <p>
                    Unter «Kalender-Abos» legen Sie eine persönliche Adresse an
                    und fügen sie im Kalenderprogramm ein. Beenden Sie ein Abo,
                    wenn die Adresse in falsche Hände gerät.
                </p>
            </InfoSection>
            <InfoSection id="tastatur" title="Tastatur">
                <ul className={TEXT_LIST}>
                    <li>
                        Ctrl K oder / öffnet die Suche nach Seiten und Befehlen.
                    </li>
                    <li>Ctrl B blendet das Menü ein und aus.</li>
                    <li>Im Monatsblatt wechseln die Pfeiltasten den Tag.</li>
                </ul>
            </InfoSection>
            <InfoSection id="kontakt" title="Etwas funktioniert nicht?">
                <p>
                    Fragen zu Terminen und Zugängen beantwortet die
                    Administration Ihrer Schule. Fehler im Programm melden Sie
                    über «Fehler melden» in der Fusszeile, bitte ohne Namen und
                    andere Personendaten. Was neu ist, steht unter{' '}
                    <Link href="/versionen" className={TEXT_LINK}>
                        Versionen
                    </Link>
                    .
                </p>
            </InfoSection>
        </InfoLayout>
    );
}

function Question({ title, children }: { title: string; children: string }) {
    return (
        <div>
            <dt className="font-medium">{title}</dt>
            <dd>{children}</dd>
        </div>
    );
}
