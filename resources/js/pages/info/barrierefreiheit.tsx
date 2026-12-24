import InfoLayout, { InfoSection, TEXT_LIST } from '@/layouts/info-layout';

export default function Accessibility() {
    return (
        <InfoLayout
            title="Barrierefreiheit"
            lead="Der Planner soll für alle bedienbar sein. Ziel sind die Richtlinien WCAG 2.1, Stufe AA."
        >
            <InfoSection id="umgesetzt" title="Was umgesetzt ist">
                <ul className={TEXT_LIST}>
                    <li>
                        Alle Funktionen gehen mit der Tastatur; der Fokus ist
                        sichtbar.
                    </li>
                    <li>
                        Zustände stehen immer als Text da, nie nur als Farbe.
                    </li>
                    <li>
                        Hell, dunkel und ein Modus mit hohem Kontrast;
                        Animationen lassen sich abschalten.
                    </li>
                    <li>
                        Zeitleiste und Monatsblatt haben mit «Liste» eine
                        gleichwertige Ansicht als Text.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="offen" title="Was noch offen ist">
                <ul className={TEXT_LIST}>
                    <li>
                        Eine Prüfung mit Bildschirmlesern durch betroffene
                        Personen steht noch aus.
                    </li>
                    <li>
                        Die Zeitleiste ist breit und muss auf kleinen
                        Bildschirmen waagrecht gescrollt werden.
                    </li>
                </ul>
            </InfoSection>
            <InfoSection id="melden" title="Hindernis melden">
                <p>
                    Melden Sie Hindernisse bitte der Administration Ihrer Schule
                    oder über «Fehler melden» in der Fusszeile, ohne
                    Personendaten.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
