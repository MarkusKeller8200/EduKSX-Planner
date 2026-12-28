# Konzept: EduKSX-Planner – Jahresplanung

Stand: 2026-12-24 · Modulschlüssel `planner` · Status: **ENTWURF** · Verantwortlich: Markus Keller

**Verbindlichkeit** (nach [KONZEPT-VORLAGE](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-VORLAGE.md)): **BESCHLOSSEN** = Vorgabe von Markus Keller mit Datum,
**EMPFOHLEN** = Vorschlag, **OFFEN** = vor der Umsetzung zu entscheiden, **ZU PRÜFEN** = Recht, Technik, Lizenz oder Kosten klären.
Der **Status** nennt den Stand der Arbeit: Offen, In Arbeit, Im Test, Erledigt. Ein Konzept ist keine Freigabe: Umgesetzt wird
erst, was als Issue mit `_1 bereit` freigegeben ist.

## 1. Ziel

EduKSX-Planner führt den Jahreskalender der Schule: Ferien, unterrichtsfreie Tage, Anlässe, Spezialwochen, Sitzungen und Fristen.
Andere Module lesen diese Termine, statt sie selbst zu führen.

**Nichtziele:** kein Schuljahr als Stammdaten (→ `connect`), keine Abläufe (→ `flow`), keine Lektionen und Ersatzstundenpläne
(→ `timetable`), keine Stoffplanung des Unterrichts, keine Einsätze und Stellvertretungen (→ `staffing`).

## 2. Ablauf

1. **Schuljahr öffnen:** Beginn und Ende kommen aus `connect`. Die Schule ergänzt Semester, Ferien und unterrichtsfreie Tage.
2. **Termine planen:** Anlässe mit Klassen bzw. Teilnehmenden, Fristen und wiederkehrende Aufgaben mit Zuständigkeit.
3. **Zeitregel wählen:** einmalig, wiederkehrend oder abhängig vom Schuljahr, z. B. «2 Monate vor Schuljahresende».
4. **Ansehen und filtern:** Zeitleiste (Bereiche × Kalenderwochen), Monat, Woche, Liste, Quartale; nach Bereich, Rolle und Quelle.
5. **Weitergeben:** `flow` startet Abläufe, `timetable` lässt Lektionen ausfallen, `time` berücksichtigt Ferien, Personen
   abonnieren den Kalender.

### Zeitregeln

| Art | Möglichkeiten |
| --- | --- |
| einmal im Jahr | Datum, Zeitraum, Kalenderwoche, Quartal, nur ein bestimmtes Jahr, alle n Jahre |
| Schuljahr | Schuljahreswechsel, Schuljahresbeginn, Semesterende, Semesterwechsel, Schuljahresende, je ± Tage, Wochen oder Monate |
| Ferien | Beginn und Ende der Herbst-, Weihnachts-, Sport-, Frühlings- und Sommerferien |
| Abschnitte | Semester, Quartal, Trimester (unüblich, nur der Vollständigkeit halber): Beginn, Ende oder ganz |
| wiederkehrend | monatlich, wöchentlich, täglich, Wochentage, Wochenende, Arbeitstage, Schultage |

**Arbeitstage** sind Montag bis Freitag ohne Feiertage des Kantons Zürich; Ferien zählen mit. **Schultage** sind ohne Ferien und
schulfreie Tage. Fällt ein Termin auf einen freien Tag, gilt die Ferienregel: beibehalten, letzter Schultag davor, erster danach
oder auslassen.

## 3. Entscheide

| Nr. | Frage | Entscheid | Verbindlichkeit | Status |
| --- | --- | --- | --- | --- |
| PL1 | Aufgabe des Moduls | Jahreskalender und Jahresplanung je Schuljahr | BESCHLOSSEN 26.11.2026 (Architektur #112, #115) | Erledigt 🟢 |
| PL2 | Jahreskalender aus dem Flow-Prototyp | kommt vollständig hierher: Termine, Ferien, Zeitregeln, Ansichten | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| PL3 | Einsatzplanung | eigenes Repo [EduKSX-Staffing](https://github.com/MarkusKeller8200/EduKSX-Staffing), Schlüssel `staffing` (ersetzt den Entscheid vom gleichen Tag, ein Repo mit zwei Modulen) | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| PL4 | Zeitarten | wie oben, Ferien werden benötigt | BESCHLOSSEN 19.11.2026 | Erledigt 🟢 |
| PL5 | Zeitpunkte und Intervalle steuern die Auswahl der Zeitregeln | ja (bisher Flow E17) | BESCHLOSSEN 24.11.2026 | Erledigt 🟢 |
| PL6 | Periode und Intervall | getrennt mit Verknüpfung: Intervall = wann genau, Periode = Häufigkeit pro Jahr; mehrjährig als «alle n Jahre ab Jahr» (bisher Flow E19) | BESCHLOSSEN 10.12.2026 | Erledigt 🟢 |
| PL7 | Technischer Aufbau | eine Anwendung mit dem Datenbankschema `planner`; `staffing` ist eine eigene Anwendung (folgt aus PL3) | BESCHLOSSEN 24.12.2026 | Erledigt 🟢 |
| PL8 | Teilaufgaben eines Termins | kurze Checkliste am Termin; mehrstufige Abläufe über die Verknüpfung mit `flow` | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |
| PL9 | Datenlizenz (MV8 W10) | Die Daten einer Instanz sind nicht zur Weiternutzung freigegeben; steht unter «Rechtliches» und in der Fusszeile | BESCHLOSSEN 24.12.2026 (Kachel) | Erledigt 🟢 |

## 4. Abgleich mit EduKSX-Architektur

| Stand im Prototyp | Gilt für dieses Konzept | Grundlage | Status |
| --- | --- | --- | --- |
| Kalender in EduKSX-Flow | in `planner` nach PL2 | Kachel 24.12.2026 | Erledigt 🟢 |
| Schuljahr im Kalender gepflegt | `connect` führt ID, Beginn und Ende; `planner` ergänzt Semester, Ferien und freie Tage | #115 | Erledigt 🟢 |
| Anmeldung nur über EduKSX-Ident, keine lokalen Konten | Lokales Login ist Standard in jedem Modul, Erwachsene mit Passkey (AN1, AN13); vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12); Ident ist ein weiterer Anbieter | [KONZEPT-ANMELDUNG](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-ANMELDUNG.md) | Erledigt 🟢 |
| Personen, Organisation und Schuljahre aus EduKSX-Core | `core` ist nur eine Bibliothek ohne Daten. Personen, Klassen und Schuljahr führt `connect`, Konten und Rollen `ident`. Bis `connect` produktiv ist, darf ein eigenständiges Modul Stammdaten befristet selbst führen, mit `platform_id` | [MODULE-UEBERSICHT](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md), #135 | Erledigt 🟢 |
| PostgreSQL 16, DB-Standard 1.3, API-Standard 1.2 | PHP 8.6 (Entscheid 28.12.2026, KONZEPT-STACK nennt 8.5), Laravel 13, Inertia/React/TypeScript, Node 26, PostgreSQL 18; DB-Standard 1.5 (1.6 im Test) und API-Standard 1.3 (1.4 im Test). SQL und OpenAPI des Prototyps sind vor der Übernahme daran anzugleichen | [KONZEPT-STACK](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-STACK.md) | Erledigt 🟢 |
| Eigene Oberflächen-Bausteine des Prototyps | Bausteine und Farben aus `@eduksx/ui` (DS32, DS34) | [KONZEPT-DESIGN](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DESIGN.md) | Erledigt 🟢 |

## 5. Anforderungen

«Herkunft» nennt die Nummer im Pflichtenheft von EduKSX-Flow bzw. den Entscheid.

| ID | Anforderung | Priorität | Herkunft | Status |
| --- | --- | --- | --- | --- |
| PLN-F-01 | Termine mit Bereich, Beteiligung je Rolle (A/E/V/M), Teilaufgaben, Quelle, Notiz und «erledigt» je Vorkommen. | MUSS | FLW-F-15 | Im Test |
| PLN-F-02 | Zeitregeln: jährlich (Quartal, KW, Datum, Zeitraum, «nur Jahr»), Schuljahresanker ± Tage/Wochen/Monate, Ferienanker, Trimester/Semester/Quartal (Beginn, Ende, ganz ± Tage), monatlich, wöchentlich, täglich, Wochentage, Wochenende, Arbeitstage (Feiertage ZH, Ostern berechnet), Schultage. | MUSS | FLW-F-16 | Im Test |
| PLN-F-03 | Ferienregel je Ereignis: beibehalten, letzter Schultag davor, erster danach, auslassen. | MUSS | FLW-F-17 | Im Test |
| PLN-F-04 | Semester, Ferien und schulfreie Tage je Schuljahr pflegen, mit Plausibilitätsprüfung und Anzahl Schultage. Beginn und Ende des Schuljahrs kommen aus `connect`. | MUSS | FLW-F-18 | Im Test |
| PLN-F-05 | Ansichten Zeitleiste (Bereiche × KW, Kalender- oder Schuljahr), Liste, Quartale; Filter nach Bereich, Rolle, Quelle, Regel, «nur offen», «nur mit Ablauf». | SOLL | FLW-F-19 | Im Test |
| PLN-F-06 | Monats- und Wochenansicht, auch mit Fristen offener Schritte aus `flow`; Export als ICS. | SOLL | FLW-F-35 | Im Test |
| PLN-F-07 | Kalender als iCalendar-Abo je Rolle. | KANN | FLW-F-22 | Im Test |
| PLN-F-08 | Anlässe und Spezialwochen (Projektwochen, Lager, Sporttage, Elternabende) mit Klassen bzw. Teilnehmenden. | MUSS | PL1 | Im Test |
| PLN-F-09 | Organisationsplanung der Schulleitung: Fristen, Sitzungen, Konvente, Zuständigkeiten. | MUSS | PL1 | Im Test |
| PLN-F-10 | Termine, Ferien, Arbeits- und Schultage über API und Ereignisse bereitstellen (`flow`, `timetable`, `time`, `staffing`). | MUSS | PL1, PL2 | Im Test |
| PLN-F-11 | Termin mit einer Ablaufvorlage aus `flow` verknüpfen; `planner` zeigt den Stand des Ablaufs. | SOLL | FLW-F-20 | In Arbeit |
| PLN-F-12 | Mehrjährige Termine («alle n Jahre ab Jahr»). | SOLL | PL6 | Im Test |
| PLN-F-13 | Kataloge Zeitpunkte, Intervalle, Perioden und Bereiche mit Kürzel, Beschreibung, Farbe und «Aktiv». | SOLL | PL5, PL6 | Im Test |
| PLN-F-14 | Fristen der Einsatzplanung (z. B. Stellenplan bis 15. Februar) als Termine übernehmen. | SOLL | STF-F-22 | Im Test |
| PLN-NF-01 | Alle Vorkommen eines Jahres in unter 500 ms bei 200 Terminen. | SOLL | FLW-NF-04 | Im Test |
| PLN-NF-02 | Zeitzone Europe/Zurich; Feiertage des Kantons Zürich berechnet (Ostern) und je Gemeinde ergänzbar. | MUSS | FLW-NF-05 | Im Test |
| PLN-NF-03 | Barrierefreiheit WCAG 2.1 AA; Zustand nie nur über Farbe. | MUSS | Architektur | Im Test |

## 6. Umsetzung

- **Berechnung** der Vorkommen als reine Funktion, je Jahr zwischengespeichert. Referenz mit Testfällen:
  [`kalender.js`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/ablaufplanung/assets/kalender.js).
- **Tabellen** (Schema `planner`, aus dem SQL von Flow): `calendar_areas`, `calendar_events` (Zeitregel als JSON),
  `calendar_event_roles`, `calendar_event_tasks`, `calendar_completions`, `school_holidays`. Neu nötig für Anlässe:
  Teilnehmende bzw. Klassen (nur Verweise auf `connect`).
- **API** (Vorschlag): `/api/v1/org/calendar-events`, `…/calendar-occurrences`, `…/completion`, `…/export`, `/school-holidays`.
  Ereignisse nach dem Muster `planner.<objekt>.<verb>`; Namen vor der Umsetzung festlegen.
- **Oberfläche:** Kalender-, Termin- und Zeitstrahl-Bausteine aus `@eduksx/ui` (DS29).

| Partner | Richtung | Inhalt |
| --- | --- | --- |
| `connect` | ← | Schuljahr, Klassen, Personen |
| `flow` | ↔ | Termine als Auslöser und Frist; Fristen offener Schritte |
| `timetable` | → | freie Tage, Spezialwochen, Lager |
| `time` | → | Ferien, Feiertage, freie Tage |
| `staffing` | ↔ | Fristen der Einsatzplanung; freie Tage |
| EduKSX-Connectors | ← | amtliche Schulferien, wenn verfügbar |

**Datenschutz:** wenig Personendaten (Zuständigkeiten, Teilnehmende). Teilnehmende Lernende nur als Klasse, wenn es genügt.

### Stand der Umsetzung (24.12.2026)

Offene bzw. abweichende Punkte der ersten Umsetzung; alles Übrige entspricht den Anforderungen oben.

| Punkt | Stand | Status |
| --- | --- | --- |
| Schuljahr | Bis `connect` produktiv ist, führt `planner` Beginn und Ende befristet selbst, mit Platz für die `platform_id` | Im Test |
| PLN-F-11 Ablaufvorlage aus `flow` | Code am Termin mit Link; den Stand meldet `flow` als Frist über die API. Eine Abfrage bei `flow` fehlt, solange es dort keine Schnittstelle gibt | In Arbeit |
| PLN-F-14 Fristen der Einsatzplanung | Andere Module melden Fristen über `/api/v1/org/external-deadlines`; `staffing` nutzt sie, sobald es gebaut ist | Im Test |
| Anmeldung (G-05) | lokale Konten mit Passwort und zweitem Faktor, dazu freiwillig Passkeys (AN7). Offen: Passkey-Pflicht (AN13; sie braucht einmalige Links per Mail, `planner` verschickt keine), OIDC (AN12) und Notfallkonten | In Arbeit |
| Mandantentrennung (G-06) | eine Instanz je Schule, `organization_id` in jeder Tabelle; keine Row-Level-Security | Offen |
| Aufbewahrung (G-04) | Fristen je Tabelle nach DB-Guideline B3 und B9 umgesetzt ([DATENSCHUTZ.md](DATENSCHUTZ.md) §2); die rechtliche Prüfung steht aus | Im Test |

## 7. Prüfpunkte vor dem Echtbetrieb

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| PLN-P-01 | Zeitregeln mit den Referenztests des Prototyps grün (alle Arten, Ferienregel, Schaltjahr, Ostern, Jahreswechsel). | Tests | Im Test |
| PLN-P-02 | Schuljahres- und Feriendaten der Schule erfasst und geprüft; keine Testdaten anderer Schulen. | Betrieb | Offen |
| PLN-P-03 | Verträge mit `flow`, `timetable` und `time` getestet. | Schnittstellen | Offen |

Gemeinsame Prüfpunkte aller Module:

| Nr. | Prüfpunkt | Bereich | Status |
| --- | --- | --- | --- |
| G-01 | Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nach IDG Kanton Zürich geprüft; Verzeichnis der Bearbeitungstätigkeiten nachgeführt. | Datenschutz | Offen |
| G-02 | ISDS-Konzept (Schutzbedarf, Massnahmen) erstellt; Personendaten nur so viele wie nötig (Datenminimierung). | Datenschutz | Offen |
| G-03 | Datenhaltung und Sicherungen in der Schweiz; Auftragsbearbeitungsvertrag mit dem Betreiber. | Datenschutz | Offen |
| G-04 | Aufbewahrungs- und Löschfristen je Tabelle festgelegt (Archivgesetz, Personalrecht), Löschung bzw. Anonymisierung automatisiert. | Datenschutz | Im Test |
| G-05 | Anmeldung nach KONZEPT-ANMELDUNG umgesetzt: Passkey für Erwachsene (AN13), vor dem Echtbetrieb OIDC mit dem Mandanten der Schule (AN12), Ident als weiterer Anbieter; zwei Notfallkonten. | Sicherheit | In Arbeit |
| G-06 | Mandantentrennung technisch durchgesetzt (Row-Level-Security o. ä.) und mit Tests über zwei Mandanten belegt. | Sicherheit | Offen |
| G-07 | Rechte-Matrix umgesetzt und je Rolle automatisiert getestet (positiv und negativ). | Sicherheit | Im Test |
| G-08 | Änderungsprotokoll (wer, wann, alt/neu) für alle fachlichen Tabellen; Protokolle manipulationssicher und mit Frist. | Sicherheit | Im Test |
| G-09 | Sicherheitsprüfung (OWASP ASVS Stufe 2, Penetrationstest) ohne offene hohe Befunde; CodeQL und Abhängigkeitsprüfung grün. | Sicherheit | Offen |
| G-10 | OpenAPI-Beschreibung vollständig, Konformitätstests gegen die laufende API grün (Fehlerformat, ETag/If-Match, Seiten). | Schnittstellen | Im Test |
| G-11 | Ereignisse an andere Module beschrieben, mit Wiederholung bei Ausfall und Idempotenz. | Schnittstellen | Im Test |
| G-12 | Barrierefreiheit WCAG 2.1 AA geprüft (Tastatur, Screenreader, Kontrast, Status nicht nur über Farbe). | Bedienung | In Arbeit |
| G-13 | Auftritt nach CI MarKusSXCH; keine Fremd-/Herstellernamen; Begriffe über EduKSX-Glossary. | Bedienung | Offen |
| G-14 | Sicherung und Wiederherstellung getestet; RTO/RPO dokumentiert und eingehalten. | Betrieb | Offen |
| G-15 | Überwachung (Verfügbarkeit, Fehler, Laufzeiten) ohne Personendaten in Protokollen; Betriebshandbuch vorhanden. | Betrieb | Offen |
| G-16 | Datenübernahme aus Prototyp bzw. Altsystem getestet; Testdaten des Prototyps nicht in der Produktion. | Betrieb | Offen |
| G-17 | Abnahme durch Projektverantwortliche:r mit Pilotschule; Schulung und Hilfetexte bereit. | Abnahme | Offen |

## 8. Offene Punkte

| Punkt | Verbindlichkeit | Status |
| --- | --- | --- |
| Grenzen der Semester und Trimester sind im Prototyp Annahmen; in der Anwendung trägt sie jede Schule beim Schuljahr selbst ein, die Vorschläge prüft sie | ZU PRÜFEN | Im Test |
| Rolle «LB» in der Jahresplanung ICT: Bezeichnung und Zuordnung. Annahme vom 24.12.2026, nicht beschlossen: Sie wird nicht mitgeliefert, eine Schule legt sie bei Bedarf unter «Kataloge» an | OFFEN | Offen |
| Für die Jahresplanung selbst gibt es noch keinen eigenen Prototyp, nur den Kalender in EduKSX-Flow | OFFEN | Offen |

## 9. Quellen

| Was | Wo |
| --- | --- |
| Klickbarer Prototyp (Kalender in Flow) | <https://markuskeller8200.github.io/EduKSX-Prototyp/ablaufplanung/> |
| README des Flow-Prototyps | [`prototypen/ablaufplanung`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/prototypen/ablaufplanung/README.md) |
| Pflichtenheft und SQL von Flow | [`PFLICHTENHEFT.md`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/flow/PFLICHTENHEFT.md), [`datenbank.sql`](https://github.com/MarkusKeller8200/EduKSX-Prototyp/blob/68d93d22215ca56be4c53d2a5ce634650fb8dbab/docs/umsetzung/flow/datenbank.sql) |
| Modulkarte `planner` | [MODULE-UEBERSICHT](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/MODULE-UEBERSICHT.md) |

## 10. Verlauf

- 2026-12-24: PL8 (Checkliste am Termin) und PL9 (Datenlizenz) per Kachel bestätigt.
- 2026-12-24: `staffing` in das eigene Repository EduKSX-Staffing verschoben (Entscheid von Markus); PL3 ersetzt, PL7 damit geklärt. PL9
  (Datenlizenz) als Empfehlung ergänzt.
- 2026-12-24: Modul `planner` erstmals umgesetzt (Auftrag von Markus im Projekt); PL7 und PL8 vorläufig nach Empfehlung.
- 2026-12-24: Konzeptentwurf aus der Modulkarte der Architektur und dem Kalender des Flow-Prototyps 0.17.5 zusammengeführt; PL2 und
  PL3 per Kachel entschieden.
