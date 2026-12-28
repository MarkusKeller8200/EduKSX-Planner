# EduKSX-Planner – Projektstand

> Stand 2026-12-28: Modul `planner` erstmals vollständig umgesetzt, erste Version 0.1.0, noch nicht für den Echtbetrieb.
> Seit 2026-12-28 mit Blueprint 0.17.0 und `@eduksx/ui` 0.18.0.
> `staffing` liegt seit dem 24.12.2026 in EduKSX-Staffing.

## Umgesetzt

| Bereich | Inhalt | Status | Konzept |
| --- | --- | --- | --- |
| Zeitregeln | alle Arten aus PL4 bis PL6, Ferienregel, Feiertage ZH; gegen die Referenzfälle des Prototyps geprüft | Im Test | KONZEPT-PLANNER §2 |
| Termine | Regel, Bereich, Rollen A/E/V/M, Teilaufgaben, Teilnehmende, Papierkorb, «erledigt» je Vorkommen | Im Test | PLN-F-01 bis 03, 08, 09, 12 |
| Schuljahre | Semester, Trimester, Ferien, freie Tage, Vorschlag, Schultage | Im Test | PLN-F-04 |
| Ansichten | Übersicht, Zeitleiste, Jahr, Monat, Woche, Tag, Liste, Quartale, Filter | Im Test | PLN-F-05, 06 |
| Weitergabe | ICS, Abo, API `planner-v1`, Ereignisse, Fristen anderer Module | Im Test | PLN-F-06, 07, 10, 14 |
| Anmeldung | Passwort mit zweitem Faktor, Passkeys freiwillig | Im Test | G-05 |
| Löschfristen | Konten löschen und wiederherstellen, Fristen je Tabelle, Löschregister | Erledigt | G-04 |
| Hilfe | nach Rolle gegliedert, mit Bildern hell und dunkel | Erledigt | KONZEPT-MODULVORLAGE W5 |
| Administration | Kataloge, Konten, Servicekonten, Einstellungen | Im Test | PLN-F-13 |
| Betrieb | Docker-Image, `docker/lokal.sh` und `docker-lokal.ps1` (lokal unter Windows getestet), CI; Server noch offen | Im Test | DEPLOY.md |

## Offen

| Punkt | Wo | Status |
| --- | --- | --- |
| Passkey-Pflicht, OIDC und Notfallkonten | #4 | Offen |
| Mandantentrennung in der Datenbank | #5 | Offen |
| Löschfristen rechtlich prüfen | #20 | Offen |
| Stand des Ablaufs aus `flow` | #7 | Offen |
| DSFA bzw. Vorabkontrolle | #3 | Offen |
| Repository-Einstellungen anwenden (von Hand und mit Workflow «Einstellungen anwenden») | UEBERGABE.md | Erledigt |

## Technik

- Laravel 13, Inertia, React, PostgreSQL 18 (Schema `planner`), `eduksx/core`, `@eduksx/ui`. Aufbau wie EduKSX-Registry.
- `app/Planner`: Zeitregeln und Vorkommen als reine Funktionen ohne Datenbank. `app/Calendar`: Lesen, Eingaben, Export.
- `app/Outbox`: Ereignisse nach aussen. `config/eduksx.php`: Rechte. `openapi/planner-v1.json`: Schnittstelle.
- Die Anwendung rechnet in UTC, Kalendertage immer in Europe/Zurich (`CalendarReader::today()`).
- Prüfen: `composer ci:check` (89 Tests, braucht PostgreSQL mit der Datenbank `planner_test`).
