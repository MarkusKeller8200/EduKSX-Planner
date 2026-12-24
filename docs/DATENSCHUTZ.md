# Datenschutz – EduKSX-Planner

Arbeitsgrundlage für den Datenschutz in diesem Projekt (aus der Start-Checkliste des GitHub-Blueprints). Sie hält
fest, was zu klären ist – sie ist **keine Aussage, dass das Projekt datenschutzkonform ist**. Jeder Punkt startet mit
Status **OFFEN** und wird erst nach Klärung durch Projektverantwortliche:r auf **BESCHLOSSEN** gesetzt (mit Datum und
Quelle bzw. Entscheid).

| Grundlage         | Wert                |
| ----------------- | ------------------- |
| Daten             | Personendaten       |
| Schutzbedarf      | intern              |
| Anwendbares Recht | IDG (Kanton Zürich) |

Werte ändern: `[datenschutz]` in `.github/blueprint.toml`.

> **DSFA bzw. Vorabkontrolle:** Wegen der Bearbeitung durch ein öffentliches Organ ist zu klären, ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist – dazu gibt es das Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären».

## 1. Datenfluss

**Status: OFFEN**

- Welche Personendaten werden erhoben, von wem, zu welchem Zweck?
- Wo werden sie gespeichert (Server, Region, Anbieter) und wohin fliessen sie (Schnittstellen, Exporte, E-Mail)?
- Skizze oder Tabelle: Quelle → Verarbeitung → Ablage → Empfänger.

**Stand der Umsetzung** (zu prüfen, kein Entscheid):

| Daten | Quelle | Ablage | Empfänger |
| --- | --- | --- | --- |
| Konto: Name, E-Mail, Rolle, Passwort (Hash), Schlüssel des zweiten Faktors (verschlüsselt), letzte Anmeldung | Administration, Person | `users` | nur Administration |
| Sitzung (verschlüsselter Inhalt, IP-Adresse, Browser) | Browser | `sessions` | niemand |
| Änderungen mit Kennung des Kontos | Anwendung | `data_changes`, `calendar_completions` | Personen mit Leserecht sehen, wer zuletzt geändert oder erledigt hat |
| Sicherheitsereignisse mit Kennungen | Anwendung | `security_events`, Protokoll | Betrieb |
| Termine: Rollen, Bereiche, Klassen statt Namen; Freitext in Notiz und Ort | Planende | `calendar_*` | Personen mit Konto, Module mit Servicekonto, Kalender-Abos |

Die Anwendung verschickt keine E-Mails und ruft keine fremden Dienste auf. Ein Kalender-Abo liest, wer die Adresse kennt; sie
wird nur als Prüfwert gespeichert, erscheint nicht im Zugriffsprotokoll und lässt sich jederzeit beenden.

## 2. Aufbewahrung und Löschung

**Status: OFFEN**

- Aufbewahrungsfrist je Datenart (gesetzliche Grundlage bzw. Archivpflicht).
- Wer löscht wann und wie (automatisch, von Hand)? Wie werden Löschungen nachgewiesen?
- Umgang mit Daten ausgetretener Personen und mit Testdaten.

**Stand der Umsetzung:** Papierkorb und beendete Abos 30 Tage, zugestellte Meldungen 30 Tage, nicht zugestellte 90 Tage (täglich
durch `planner:aufraeumen`). Für Konten, `data_changes` und das Sicherheitsprotokoll fehlt eine Frist (#6).

## 3. Zugriffskonzept

**Status: OFFEN**

- Rollen und Rechte: wer sieht und ändert welche Daten?
- Anmeldung, Mehrfaktor, Protokollierung der Zugriffe.
- Administratorzugänge und Notfallzugriff.

**Stand der Umsetzung:** drei Rollen nach [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md), zweiter Faktor für alle Konten Pflicht, begrenzte
Anmeldeversuche, Protokoll der Anmeldungen und Kontoänderungen. Passkey und OIDC folgen (#4), Mandantentrennung siehe #5.

## 4. Drittanbieter und KI-Dienste

**Status: OFFEN**

- Welche externen Dienste (Hosting, E-Mail, Analyse, Bibliotheken mit Netzwerkzugriff) erhalten Daten?
- KI-Dienste: Werden Personendaten an KI-Dienste übermittelt? Wenn ja, mit welcher Rechtsgrundlage und welchem Vertrag
  (Auftragsbearbeitung, Datenstandort, keine Nutzung zum Training)?
- Verträge und Auftragsbearbeitungen sind festgehalten (Ablageort).

**Stand der Umsetzung:** keine externen Dienste, keine KI im Betrieb, Schriften und Skripte vom eigenen Server.

## 5. Backups und Wiederherstellung

**Status: OFFEN**

- Was wird wie oft gesichert, wo liegen die Sicherungen, wie lange werden sie aufbewahrt?
- Sind Sicherungen verschlüsselt? Wann wurde die Wiederherstellung zuletzt getestet?

**Stand der Umsetzung:** Das lokale Skript sichert vor jedem Update in das Datenbank-Volume (unverschlüsselt, letzte fünf);
Zurückspielen am 24.12.2026 getestet. Ein Konzept für TEST und PROD fehlt.

## 6. Rechte der betroffenen Personen

**Status: OFFEN**

- Auskunft, Berichtigung, Löschung: Ablauf und zuständige Stelle.
- Information der betroffenen Personen (Datenschutzerklärung bzw. Hinweis in der Anwendung).

## Entscheide

| Datum | Punkt | Entscheid | Quelle |
| ----- | ----- | --------- | ------ |
|       |       |           |        |
