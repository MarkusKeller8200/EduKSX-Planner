import { Alert } from '@eduksx/ui';
import InfoLayout, { InfoSection, TEXT_LIST } from '@/layouts/info-layout';

export default function Privacy() {
    return (
        <InfoLayout
            title="Datenschutz"
            lead="Der Planner plant mit Rollen, Bereichen und Klassen statt mit Namen. Personendaten fallen nur bei den Konten an."
        >
            <Alert variant="info">
                Diese Seite beschreibt, was das Programm tut. Verantwortlich für
                die Bearbeitung ist die Schule, die es betreibt; massgebend ist
                ihre Datenschutzerklärung (Gesetz über die Information und den
                Datenschutz, IDG, Kanton Zürich).
            </Alert>
            <InfoSection id="daten" title="Welche Personendaten">
                <ul className={TEXT_LIST}>
                    <li>
                        Konto: Name, E-Mail, Rolle, Passwort (nur als Prüfwert),
                        Schlüssel für den zweiten Faktor (verschlüsselt), Tag
                        der letzten Anmeldung.
                    </li>
                    <li>
                        Passkey (freiwillig): öffentlicher Schlüssel,
                        Bezeichnung, Tag der Einrichtung und der letzten
                        Nutzung. Fingerabdruck und Gesicht bleiben auf dem
                        Gerät. Je nach Gerät liegt der Passkey zusätzlich beim
                        Anbieter, z. B. Apple, Google oder Microsoft.
                    </li>
                    <li>
                        Verlauf: welches Konto wann einen Termin, ein Schuljahr
                        oder einen Katalog geändert oder etwas als erledigt
                        vermerkt hat.
                    </li>
                    <li>
                        Sicherheitsprotokoll: Anmeldungen und Änderungen an
                        Konten, nur mit Kennungen.
                    </li>
                    <li>
                        Kalender-Abo: Bezeichnung, Rolle und Tag des letzten
                        Abrufs.
                    </li>
                </ul>
                <p>
                    Termine, Notizen und Teilnehmende sind nicht für Angaben zu
                    einzelnen Personen gedacht.
                </p>
            </InfoSection>
            <InfoSection id="dauer" title="Wie lange">
                <ul className={TEXT_LIST}>
                    <li>
                        Gelöschte Termine und beendete Abos: 30 Tage, danach
                        endgültig gelöscht.
                    </li>
                    <li>
                        Meldungen an andere Module: 30 Tage nach der Zustellung,
                        sonst 90 Tage.
                    </li>
                    <li>
                        Sitzungen: enden nach Untätigkeit oder beim Abmelden.
                    </li>
                    <li>
                        Konten: bis die Administration sie beim Austritt löscht,
                        danach 30 Tage wiederherstellbar. Auf Gesuch der Person
                        sofort. Termine bleiben ohne Bezug auf die Person
                        bestehen.
                    </li>
                    <li>
                        Verlauf: solange der Termin, das Schuljahr oder der
                        Katalogeintrag besteht.
                    </li>
                    <li>Sicherheitsprotokoll: 1 Jahr.</li>
                </ul>
            </InfoSection>
            <InfoSection id="weitergabe" title="Weitergabe">
                <p>
                    Das Programm verschickt keine Mails, bindet keine fremden
                    Dienste ein und misst keine Besuche. Andere EduKSX-Module
                    erhalten nur, was die Administration mit einem Servicekonto
                    freigibt. Ein Kalender-Abo kann lesen, wer seine Adresse
                    kennt.
                </p>
            </InfoSection>
            <InfoSection id="browser" title="Im Browser">
                <p>
                    Es gibt nur technisch nötige Cookies für Sitzung und Schutz
                    der Formulare. Farbschema, Breite und Menü merkt sich der
                    Browser selbst; diese Angaben verlassen das Gerät nicht.
                </p>
            </InfoSection>
            <InfoSection id="rechte" title="Ihre Rechte">
                <p>
                    Für Auskunft, Berichtigung und Löschung wenden Sie sich an
                    die Schule, die den Kalender betreibt.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
