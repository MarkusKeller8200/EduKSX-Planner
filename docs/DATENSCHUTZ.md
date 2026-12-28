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
| Passkey (freiwillig): öffentlicher Schlüssel, Bezeichnung, Tag der Einrichtung und der letzten Nutzung; keine biometrischen Daten | Person | `auth_passkeys` | nur die Person selbst; synchronisierte Passkeys liegen zusätzlich beim Anbieter des Geräts |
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

**Stand der Umsetzung** nach EduKSX-Architektur, KONZEPT-DB-GUIDELINE B3 und B9 (DB-E15); rechtlich noch zu prüfen (#20). Täglich
durch `planner:aufraeumen`, das Sicherheitsprotokoll durch `eduksx:sicherheitsprotokoll --prune`:

| Daten | Tabelle | Frist | Status |
| --- | --- | --- | --- |
| Termine im Papierkorb | `calendar_events` samt Rollen, Teilaufgaben, Teilnehmenden, Vermerken | 30 Tage | Im Test |
| Schuljahre, Ferien, Kataloge, Fristen anderer Module | `school_years`, `school_holidays`, `calendar_areas`, `calendar_roles`, `calendar_sources`, `calendar_terms`, `external_deadlines` | bis zur Löschung durch die Schule bzw. das Modul | Im Test |
| Konten | `users`, `auth_passkeys` | bis zur Löschung beim Austritt, danach 30 Tage wiederherstellbar; auf Gesuch sofort | Im Test |
| Kalender-Abos | `calendar_subscriptions` | 30 Tage nach dem Beenden, sonst mit dem Konto | Im Test |
| Änderungen | `data_changes` | solange das Objekt besteht | Im Test |
| Sicherheitsprotokoll | `security_events` | 1 Jahr | Im Test |
| Meldungen an andere Module | `outbox_events` | 30 Tage nach der Zustellung, sonst 90 Tage | Im Test |
| Sitzungen | `sessions` | 2 Stunden ohne Aktivität | Im Test |

Mit dem Konto verschwindet jeder Bezug auf die Person: Termine und Protokolle bleiben ohne Kennung bestehen. Das Löschregister des
Core verhindert, dass eine Sicherung gelöschte Konten zurückbringt; es braucht im Betrieb `EDUKSX_ERASURE_KEY` und eine eigene Ablage
(DEPLOY.md). Gesperrte Konten bleiben, bis die Administration sie löscht.

## 3. Zugriffskonzept

**Status: OFFEN**

- Rollen und Rechte: wer sieht und ändert welche Daten?
- Anmeldung, Mehrfaktor, Protokollierung der Zugriffe.
- Administratorzugänge und Notfallzugriff.

**Stand der Umsetzung:** drei Rollen nach [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md), zweiter Faktor für alle Konten Pflicht, begrenzte
Anmeldeversuche, Protokoll der Anmeldungen und Kontoänderungen. Passkey freiwillig; Pflicht und OIDC folgen (#4), Mandantentrennung siehe #5.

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
