# Changelog – EduKSX-Planner

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- Einheitlicher Start im lokalen Docker mit `docker/lokal.sh`, für alle Module gleich. `docker-lokal.ps1` ruft ihn auf; Konten,
  Termine und Sicherungen bleiben erhalten (#26).
- Servicekonten ohne verantwortliche Person sind in der Administration gekennzeichnet, mit Hinweis zum weiteren Vorgehen (#43).

### Geändert

- PHP 8.6 statt 8.5 beim Bauen, im Betrieb und in den Prüfungen (#34).
- Pakete mit Sicherheitskorrekturen eingespielt, dazu EduKSX-Core 0.14.0 (#42).
- Titel erscheinen in den Stilen Campus und Bühne in der Schrift Space Grotesk, vom eigenen Server (#24).
- Dependabot schlägt neue Stände auch für PHP-Pakete, npm und Docker vor (#25).
- Einträge im Sicherheitsprotokoll zur Anmeldung mit Passkey nennen die Organisation. Wird das Konto einer verantwortlichen Person
  gelöscht, steht das im Protokoll des Servicekontos (#43).

## [0.1.0] – 2026-12-28

### Neu

- Jahreskalender mit Zeitregeln: Datum, Zeitraum, Kalenderwoche, Quartal, Schuljahr, Ferien, Semester, Trimester und
  wiederkehrende Termine; Feiertage im Kanton Zürich und Ferienregel sind eingerechnet.
- Ansichten Zeitleiste, Jahr, Monat, Woche, Tag, Liste und Quartale mit Filtern nach Bereich, Rolle, Art, Quelle und Regel.
- Übersicht mit überfälligen und kommenden Terminen, «erledigt» je Vorkommen und Teilaufgaben als Checkliste.
- Schuljahre mit Semestern, Ferien und freien Tagen, Vorschlag aus dem Vorjahr und Anzahl Schultage.
- Export als ICS und persönliche Kalender-Abos je Rolle.
- REST-API für andere Module mit Servicekonten, Fristen anderer Module und Ereignisse bei Änderungen.
- Lokale Konten mit zweitem Faktor, drei Rollen, Kataloge, Einstellungen und Papierkorb.
- Docker-Image und Skript `docker-lokal.ps1` für den Betrieb auf dem eigenen Rechner; das Einmalpasswort steht in einer Datei.
- Eigene Seite «Impressum» mit Angaben aus den Einstellungen, Seite «Rechtliches» mit Datenlizenz, alle Pflichtlinks in der
  Fusszeile. Bei der Anmeldung lässt sich das Passwort anzeigen.
- Anmeldung mit Passkey: Fingerabdruck, Gesicht oder PIN statt Passwort und Code. Einrichten unter «Mein Konto», freiwillig (#4).
- Konten lassen sich löschen und 30 Tage lang wiederherstellen; auf Gesuch der Person sofort endgültig. Verlauf und Protokolle haben
  jetzt Fristen (#6).
- Hilfe nach Rolle gegliedert, mit Bildern in Hell und Dunkel (#14).

### Geändert

- Oberfläche auf `@eduksx/ui` 0.18.0: Unter «Erscheinungsbild» lassen sich neu die Stile Campus, Bühne und Clay wählen.
  Mehrtägige Termine laufen im Monat als Balken. Die eingeklappte Seitenleiste zeigt je Hauptmenü ein Symbol mit Kurzwort.
- Beim Bearbeiten von Terminen und Schuljahren ist «Speichern» erst nach einer Änderung aktiv.
- Fusszeile in der gemeinsamen Reihenfolge aller Module; Bilder der Hilfe neu aufgenommen.
- GitHub-Blueprint 0.17.0.

### Behoben

- Die Seite «Einstellungen» zeigt wieder alle Einstellungen statt einer leeren Seite (#22).
