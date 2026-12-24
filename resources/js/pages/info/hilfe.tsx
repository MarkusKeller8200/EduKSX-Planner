import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import InfoLayout, {
    InfoSection,
    TEXT_LINK,
    TEXT_LIST,
} from '@/layouts/info-layout';

const TOPICS = [
    ['lesen', 'Kalender lesen'],
    ['planen', 'Termine planen'],
    ['verwalten', 'Programm verwalten'],
    ['anmelden', 'Anmelden'],
    ['regeln', 'Fragen zu den Regeln'],
    ['tastatur', 'Tastatur'],
    ['kontakt', 'Etwas funktioniert nicht?'],
] as const;

/** Hilfe in Einfacher Sprache, nach Rolle gegliedert, mit Bildern (KONZEPT-MODULVORLAGE W5). */
export default function Help() {
    return (
        <InfoLayout
            title="Hilfe"
            lead="Der Planner führt den Jahreskalender der Schule. Ein Termin wird einmal mit einer Regel erfasst und erscheint danach jedes Jahr am richtigen Tag. Die Bilder zeigen erfundene Daten."
        >
            <nav aria-label="Inhalt dieser Seite">
                <ul className="flex flex-wrap gap-x-5 gap-y-2">
                    {TOPICS.map(([id, label]) => (
                        <li key={id}>
                            <a href={`#${id}`} className={TEXT_LINK}>
                                {label}
                            </a>
                        </li>
                    ))}
                </ul>
            </nav>
            <InfoSection id="lesen" title="Kalender lesen">
                <p>Das können alle mit einem Konto.</p>
                <p>
                    Die <To href="/">Übersicht</To> zeigt zuerst, was überfällig
                    ist, und danach, was bald kommt.
                </p>
                <Shot
                    name="uebersicht"
                    height={640}
                    alt="Seite Übersicht: oben die Anzahl überfälliger Termine, die Ferien und die verbleibenden Schultage, darunter die Liste der überfälligen Termine mit der Schaltfläche «Erledigt»."
                />
                <p>
                    Der <To href="/kalender">Kalender</To> hat vier Ansichten:
                </p>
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
                <Shot
                    name="zeitleiste"
                    height={640}
                    alt="Seite Kalender als Zeitleiste: je Bereich eine Zeile, die Termine liegen in ihrer Kalenderwoche, eine Linie zeigt den heutigen Tag."
                />
                <p>
                    Filter und Zeitraum stehen in der Adresse der Seite. Eine
                    Ansicht lässt sich so als Lesezeichen speichern oder
                    weitergeben.
                </p>
                <h3 className="font-semibold">
                    Kalender auf dem Handy oder in Outlook
                </h3>
                <p>
                    Unter <To href="/abos">Kalender-Abos</To> legen Sie eine
                    persönliche Adresse an und fügen sie im Kalenderprogramm
                    ein. Beenden Sie ein Abo, wenn die Adresse in falsche Hände
                    gerät.
                </p>
            </InfoSection>
            <InfoSection id="planen" title="Termine planen">
                <p>Dafür brauchen Sie die Rolle «Planen».</p>
                <ol className="flex list-decimal flex-col gap-2 pl-5">
                    <li>
                        <strong>Schuljahr erfassen:</strong> Tragen Sie unter{' '}
                        <To href="/schuljahre">Schuljahre</To> den ersten und
                        letzten Schultag, Semester, Ferien und freie Tage ein.
                        Das nächste Schuljahr schlägt das Programm aus dem
                        letzten vor.
                    </li>
                    <li>
                        <strong>Termine anlegen:</strong> Öffnen Sie{' '}
                        <To href="/termine/neu">Neuer Termin</To>. Wählen Sie
                        Titel, Bereich und Regel, zum Beispiel «Kalenderwoche
                        22» oder «zwei Wochen vor den Herbstferien». Die
                        Vorschau zeigt sofort die nächsten Daten.
                    </li>
                    <li>
                        <strong>Dranbleiben:</strong> Tippen Sie auf «Erledigt»,
                        wenn etwas gemacht ist. Das gilt nur für dieses eine
                        Mal; nächstes Jahr ist der Termin wieder offen.
                    </li>
                </ol>
                <Shot
                    name="schuljahre"
                    height={340}
                    alt="Seite Schuljahre: Tabelle mit erstem und letztem Schultag, Anzahl Schultage und Prüfung je Schuljahr."
                />
                <Shot
                    name="termin"
                    height={640}
                    alt="Seite Neuer Termin: oben Titel, Art und Bereich, darunter die Regel, nach der sich der Termin wiederholt."
                />
                <p>
                    Gelöscht und doch gebraucht? Im{' '}
                    <To href="/termine/papierkorb">Papierkorb</To> bleiben
                    Termine 30 Tage lang.
                </p>
            </InfoSection>
            <InfoSection id="verwalten" title="Programm verwalten">
                <p>Dafür brauchen Sie die Rolle «Administration».</p>
                <ul className={TEXT_LIST}>
                    <li>
                        <To href="/admin/benutzer">Benutzer</To>: Konten
                        anlegen, Rollen vergeben, Zugang zurücksetzen. Verlässt
                        jemand die Schule, löschen Sie das Konto. Es lässt sich
                        noch 30 Tage lang wiederherstellen.
                    </li>
                    <li>
                        <To href="/admin/kataloge">Kataloge</To>: Bereiche,
                        Rollen und Quellen an die Schule anpassen.
                    </li>
                    <li>
                        <To href="/admin/servicekonten">Servicekonten</To>:
                        anderen Programmen Zugriff geben.
                    </li>
                    <li>
                        <To href="/admin/einstellungen">Einstellungen</To>: Name
                        der Schule und Angaben im Impressum.
                    </li>
                </ul>
                <Shot
                    name="benutzer"
                    height={460}
                    alt="Seite Benutzer: Tabelle der Konten mit Rolle, Zustand und letzter Anmeldung, darunter die Erklärung der drei Rollen."
                />
            </InfoSection>
            <InfoSection id="anmelden" title="Anmelden">
                <p>
                    Sie melden sich mit E-Mail, Passwort und einem Code aus der
                    App auf Ihrem Handy an. Schneller geht es mit einem Passkey:
                    Dann genügt der Fingerabdruck, das Gesicht oder die PIN
                    Ihres Geräts. Einrichten können Sie ihn unter{' '}
                    <To href="/konto">Mein Konto</To>.
                </p>
                <p>
                    Passwort oder Handy verloren? Die Administration Ihrer
                    Schule setzt den Zugang zurück.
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

function To({ href, children }: { href: string; children: string }) {
    return (
        <Link href={href} className={TEXT_LINK}>
            {children}
        </Link>
    );
}

/** Bild in der Farbe der Anzeige; ein Tipp darauf öffnet es gross. Neu aufnehmen: scripts/hilfe-bilder.mjs */
function Shot({
    name,
    height,
    alt,
}: {
    name: string;
    height: number;
    alt: string;
}) {
    const image = (file: string, className: string): ReactNode => (
        <a href={`/bilder/hilfe/${file}.webp`} className={className}>
            <img
                src={`/bilder/hilfe/${file}.webp`}
                alt={`${alt} Bild gross anzeigen.`}
                width={1000}
                height={height}
                loading="lazy"
                className="h-auto w-full rounded-lg border border-border"
            />
        </a>
    );

    return (
        <>
            {image(name, 'block dark:hidden')}
            {image(`${name}-dunkel`, 'hidden dark:block')}
        </>
    );
}
