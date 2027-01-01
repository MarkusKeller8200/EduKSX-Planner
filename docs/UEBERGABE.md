# Übergabe an einen neuen Chat – EduKSX-Planner

Stand: **2026-12-28** – Modul `planner` umgesetzt, erste Version 0.1.0.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende `KONZEPT-*.md`.

**Stand Code und CI**

- Das Modul liegt in `main`. Lokal läuft es als Container `eduksx-planner` (`docker-lokal.ps1` bzw. `docker/lokal.sh`, DEPLOY.md).
- Version 0.1.0 ist das erste Release. Das nächste (0.2.0) nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check`; lokal testen mit `docker-lokal.ps1` (DEPLOY.md).

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt |
| --- | --- | --- | --- |
| #1 | 0.2.0 – Anmeldung und Datenschutz | Offen | Abgleich mit EduKSX-Architektur 0.4.0; Blueprint und Grundgerüst sind da, Testliste noch nicht abgehakt |
| #3 | 0.2.0 – Anmeldung und Datenschutz | Offen (`triage`) | DSFA bzw. Vorabkontrolle klären |
| #4 | 0.2.0 – Anmeldung und Datenschutz | In Arbeit | Passkeys umgesetzt; Pflicht, OIDC und Notfallkonten offen |
| #5 | 0.2.0 – Anmeldung und Datenschutz | Offen (`triage`) | Mandantentrennung in der Datenbank |
| #7 | 0.2.0 – Anmeldung und Datenschutz | Offen (`triage`) | Stand des Ablaufs aus `flow` |
| #10 | 0.2.0 – Anmeldung und Datenschutz | Offen | Fremdkomponenten prüfen (monatlich, automatisch) |
| #20 | 0.2.0 – Anmeldung und Datenschutz | Offen (`triage`) | Löschfristen rechtlich prüfen (Folge aus #6) |
| #43 | 0.2.0 – Anmeldung und Datenschutz | Im Test | Neuerungen aus EduKSX-Core 0.14.0 übernehmen |

Mit 0.1.0 geschlossen: #6 (Löschfristen) und #14 (Hilfe mit Bildern), #22 (Seite «Einstellungen»), dazu #2 und #9.

Für 0.2.0 bereits geschlossen: #24 (Titelschrift Space Grotesk), #25 (Dependabot für alle Pakete) und #26 (`docker/lokal.sh`), alle
getestet am 28.12.2026, #26 unter Windows mit erhaltenen Daten.
Ebenfalls geschlossen: #34 (PHP 8.6), von Projektverantwortliche:r am 31.12.2026 getestet.
Ebenso #42 (Sicherheitskorrekturen, EduKSX-Core 0.14.0), am 01.01.2027 getestet.

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Von Hand durch Projektverantwortliche:r**

| Punkt | Status |
| --- | --- |
| Secret `BLUEPRINT_ADMIN_TOKEN` eintragen | Erledigt |
| Einstellungen «von Hand» gemäss Blueprint setzen (Kennungen in `.github/blueprint.toml` › `[konformitaet]`) | Erledigt |
| Token für dieses Repository freigeben und Workflow «Einstellungen anwenden» ausführen (2026-12-24: 15 erledigt, 0 fehlgeschlagen) | Erledigt |
| Für einen Server: `APP_URL`, `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PFAD` in `.github/blueprint.toml` sowie Secrets `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS` und Deploy-Key eintragen; für den lokalen Betrieb nicht nötig | Offen |

**Hinweise für die Arbeit**

- Tests laufen nur mit PostgreSQL, nicht mit SQLite. Vor den Tests `npm run build` ausführen.
- Core überschreibt Konfiguration nur auf der obersten Ebene: Wer in `config/eduksx.php` einen Schlüssel setzt, setzt ihn ganz.
- `docs/ROLLEN-RECHTE.md` und `docs/LIZENZEN.md` sind erzeugt, nicht von Hand ändern.
- Bilder der Hilfe nach sichtbaren Änderungen neu aufnehmen: `scripts/hilfe-bilder.mjs`, nur mit erfundenen Daten. Sie liegen in
  `public/bilder/hilfe`; ein Ordner `public/hilfe` würde die Seite `/hilfe` verdecken.
- Passkeys hängen am Host von `APP_URL`: Mit einer neuen Adresse gelten bestehende Passkeys nicht mehr.
- Dependabot schreibt `composer.lock` mit einem älteren Composer; der im Image meldet danach «lock file is not up to date». Harmlos,
  beheben mit `composer update --lock` (Composer ab 2.11, ändert keine Pakete).
- Vite+: `vite-plus` und das Kernpaket (`vite` in `dependencies` und `overrides`) immer zusammen anheben, Dependabot hebt nur das erste an.
- `assertAccessManifestConforms()` aus EduKSX-Core gilt nur für das Berechtigungsmanifest nach Schema 2. Der Planner hat noch die bisherige
  Form; den Test erst mit der Umstellung ergänzen (#43).
- Neue Seiten gehören in `resources/js/lib/nav.tsx`, sonst schlägt `SitemapTest` fehl.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-28 – Version 0.1.0

- #6 und #14 abgehakt und geschlossen, Offenes nach 0.2.0 verschoben, #20 für die rechtliche Prüfung der Löschfristen angelegt.
- Offen: siehe Tabellen oben.

### Sitzung 2026-12-28 – Blueprint 0.17.0 und UI 0.18.0

| Punkt | Status |
| --- | --- |
| Blueprint 0.17.0 und `@eduksx/ui` 0.18.0 samt «Übernahme nötig» seit 0.14.0 | Erledigt |
| Titelschrift Space Grotesk für die Stile Campus und Bühne: Paket am 28.12.2026 freigegeben (#24) | Erledigt |
| `.github/dependabot.yml` deckt neu auch Composer, npm und Docker ab (#25) | Erledigt |
| `docker/lokal.sh` (Blueprint, `[lokal]`): `docker-lokal.ps1` ruft das Skript auf (#26) | Erledigt |
| Seite «Einstellungen» blieb leer (#22), beim Prüfen gefunden, nicht vom Update verursacht | Erledigt |

### Sitzung 2026-12-24 – Offenes aus dem Konzept

- Hilfe mit Bildern (#14), Löschfristen und Konten löschen (#6), Passkeys (#4, erster Teil).
- Offen: siehe Tabellen oben.

### Sitzung 2026-12-24 – Modul planner

- Blueprint angewendet, Modul `planner` nach Konzept und Prototyp umgesetzt, Docker-Image und Skript erstellt.
- Offen: siehe Tabellen oben.

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-28: PHP 8.6 statt 8.5 (#34), Abweichung von KONZEPT-STACK. `mbstring` baut das `Dockerfile` selbst, weil es dem
  Image ab PHP 8.6 fehlt.
- Entscheid 2026-12-28: #24 (neues Paket Space Grotesk), #25 und #26 für 0.2.0 freigegeben.
- Entscheid 2026-12-28: Erste Version 0.1.0; offene Issues kommen in 0.2.0.
- Entscheid 2026-12-24: PL8 Checkliste am Termin, PL9 Daten nicht zur Weiternutzung freigegeben.
- Entscheid 2026-12-24: `staffing` liegt im eigenen Repository EduKSX-Staffing (PL3), hier bleibt nur `planner` (PL7).
