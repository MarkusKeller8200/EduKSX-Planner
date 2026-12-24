# EduKSX-Planner – Projektstand

> Stand 2026-12-24: Modul `planner` erstmals vollständig umgesetzt und bereit zum Testen, noch nicht gemergt und ohne Release.
> Modul `staffing` hat ein Konzept, aber keinen Code.

## Umgesetzt

| Bereich | Inhalt | Status | Konzept |
| --- | --- | --- | --- |
| Zeitregeln | alle Arten aus PL4 bis PL6, Ferienregel, Feiertage ZH; gegen die Referenzfälle des Prototyps geprüft | Im Test | KONZEPT-PLANNER §2 |
| Termine | Regel, Bereich, Rollen A/E/V/M, Teilaufgaben, Teilnehmende, Papierkorb, «erledigt» je Vorkommen | Im Test | PLN-F-01 bis 03, 08, 09, 12 |
| Schuljahre | Semester, Trimester, Ferien, freie Tage, Vorschlag, Schultage | Im Test | PLN-F-04 |
| Ansichten | Übersicht, Zeitleiste, Jahr, Monat, Woche, Tag, Liste, Quartale, Filter | Im Test | PLN-F-05, 06 |
| Weitergabe | ICS, Abo, API `planner-v1`, Ereignisse, Fristen anderer Module | Im Test | PLN-F-06, 07, 10, 14 |
| Administration | Kataloge, Konten, Servicekonten, Einstellungen | Im Test | PLN-F-13 |
| Betrieb | Docker-Image, `docker-lokal.ps1`, CI | Im Test | DEPLOY.md |

## Offen

| Punkt | Wo | Status |
| --- | --- | --- |
| PL7 und PL8 bestätigen (umgesetzt nach Empfehlung) | KONZEPT-PLANNER §3 | Offen |
| Passkey und OIDC | #4 | Offen |
| Mandantentrennung in der Datenbank | #5 | Offen |
| Aufbewahrungsfristen | #6 | Offen |
| Stand des Ablaufs aus `flow` | #7 | Offen |
| DSFA bzw. Vorabkontrolle | #3 | Offen |
| Repository-Einstellungen anwenden (von Hand gesetzt; Workflow «Einstellungen anwenden» wartet auf Freigabe des Tokens) | UEBERGABE.md | In Arbeit |
| Modul `staffing` | KONZEPT-STAFFING | Offen |

## Technik

- Laravel 13, Inertia, React, PostgreSQL 18 (Schema `planner`), `eduksx/core`, `@eduksx/ui`. Aufbau wie EduKSX-Registry.
- `app/Planner`: Zeitregeln und Vorkommen als reine Funktionen ohne Datenbank. `app/Calendar`: Lesen, Eingaben, Export.
- `app/Outbox`: Ereignisse nach aussen. `config/eduksx.php`: Rechte. `openapi/planner-v1.json`: Schnittstelle.
- Die Anwendung rechnet in UTC, Kalendertage immer in Europe/Zurich (`CalendarReader::today()`).
- Prüfen: `composer ci:check` (79 Tests, braucht PostgreSQL mit der Datenbank `planner_test`).
