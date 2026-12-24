import InfoLayout, { InfoSection } from '@/layouts/info-layout';

export default function AiNotes() {
    return (
        <InfoLayout
            title="Hinweise zu KI"
            lead="KI hilft beim Entwickeln, nicht beim Planen Ihrer Schule."
        >
            <InfoSection id="betrieb" title="Im Betrieb">
                <p>
                    Der Planner enthält keine KI-Funktion und sendet keine Daten
                    an KI-Dienste. Termine berechnet ein festes Regelwerk, das
                    für gleiche Angaben immer das gleiche Ergebnis liefert.
                </p>
            </InfoSection>
            <InfoSection id="entwicklung" title="In der Entwicklung">
                <p>
                    Programm, Tests und Texte entstehen mit Unterstützung von
                    KI-Werkzeugen. Änderungen laufen über automatische Prüfungen
                    und werden vor der Übernahme von einem Menschen freigegeben.
                    Für Tests kommen nur erfundene Daten zum Einsatz.
                </p>
            </InfoSection>
        </InfoLayout>
    );
}
