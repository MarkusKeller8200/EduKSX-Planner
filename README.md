# EduKSX-Planner

Jahresplanung und Einsatzplanung. Teil der EduKSX-Plattform.

Dieses Repository enthält zwei Module: **planner** plant das Schuljahr mit Ferien, Anlässen und Fristen, **staffing** plant
Stellen, Pensen und Einsätze der Mitarbeitenden.

| Modul | Stand | Status |
| --- | --- | --- |
| `planner` | Erste Umsetzung, bereit zum Testen; noch nicht für den Echtbetrieb | Im Test |
| `staffing` | Konzept, kein Code | Offen |

## Was planner kann

- **Termine mit Regeln:** einmal erfassen, jedes Jahr am richtigen Tag, zum Beispiel «zwei Wochen vor den Herbstferien».
  Ferien, Feiertage im Kanton Zürich und Schultage sind eingerechnet.
- **Ansichten:** Zeitleiste nach Bereichen und Kalenderwochen, Jahr, Monat, Woche, Tag, Liste und Quartale, mit Filtern.
- **Zuständigkeit und Erledigung:** Rollen A/E/V/M, Teilaufgaben, «erledigt» je Vorkommen, Übersicht über Überfälliges.
- **Schuljahre:** Semester, Ferien und freie Tage, mit Vorschlag aus dem Vorjahr und Anzahl Schultage.
- **Weitergabe:** ICS-Export, Kalender-Abo je Rolle, REST-API und Ereignisse für andere Module.

## Lokal starten (Windows)

Braucht Git und Docker Desktop. In PowerShell, im Ordner dieses Repositorys:

```powershell
powershell -ExecutionPolicy Bypass -File .\docker-lokal.ps1 -Demo
```

Das Skript holt den Stand von GitHub, baut das Abbild, startet «eduksx-planner» auf <http://localhost:4200/> und zeigt beim
ersten Mal das Startpasswort. Einen offenen Pull Request testet `-PullRequest <Nummer>`. Mehr dazu in [DEPLOY.md](DEPLOY.md).

## Entwickeln

PHP 8.5, Node 26 und PostgreSQL 18. Zugang zur Datenbank in `.env`, für Tests eine zweite Datenbank `planner_test`.

```bash
composer setup              # Abhängigkeiten, .env, Migration, Oberfläche
php artisan planner:einrichten
php artisan planner:konto-anlegen admin@schule.example "Administration"
php artisan planner:demo    # erfundene Daten
composer ci:check           # alle Prüfungen
```

## Dokumentation

- [Konzept Jahresplanung (Modul `planner`)](docs/KONZEPT-PLANNER.md)
- [Konzept Einsatzplanung (Modul `staffing`)](docs/KONZEPT-STAFFING.md) und
  [Fachregeln, Kanton Zürich](docs/ANFORDERUNGEN-STAFFING.md)
- [Rollen und Rechte](docs/ROLLEN-RECHTE.md), [Datenschutz](docs/DATENSCHUTZ.md), [Lizenzen](docs/LIZENZEN.md)
- [Projektstand](docs/PROJEKTSTAND.md), [Übergabe](docs/UEBERGABE.md), [Mitarbeiten](CONTRIBUTING.md)

Plattformweite Vorgaben stehen in [EduKSX-Architektur](https://github.com/MarkusKeller8200/EduKSX-Architektur). Den
klickbaren Prototyp gibt es in [EduKSX-Prototyp](https://github.com/MarkusKeller8200/EduKSX-Prototyp).
