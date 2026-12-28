# Übergabe an einen neuen Chat – EduKSX-Planner

Stand: **2026-12-24** – Modul `planner` umgesetzt und in `main` (PR #8), kein Release.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-24)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → passende `KONZEPT-*.md`.

**Stand Code und CI**

- Das Modul liegt in `main`. Lokal läuft es als Container `eduksx-planner` (`docker-lokal.ps1`, DEPLOY.md).
- Noch kein Release. Nächstes nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check`; lokal testen mit `docker-lokal.ps1` (DEPLOY.md).

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt |
| --- | --- | --- | --- |
| #3 | 0.1.0 – Jahreskalender | Offen (`triage`) | DSFA bzw. Vorabkontrolle klären |
| #4 | 0.1.0 – Jahreskalender | In Arbeit | Passkeys umgesetzt; Pflicht, OIDC und Notfallkonten offen |
| #5 | 0.1.0 – Jahreskalender | Offen (`triage`) | Mandantentrennung in der Datenbank |
| #6 | 0.1.0 – Jahreskalender | Im Test | Fristen umgesetzt; rechtliche Prüfung offen |
| #7 | 0.1.0 – Jahreskalender | Offen (`triage`) | Stand des Ablaufs aus `flow` |
| #14 | 0.1.0 – Jahreskalender | Im Test | Hilfe mit Bildern, nach Rolle |
| #22 | 0.1.0 – Jahreskalender | Im Test | Seite «Einstellungen» blieb leer, behoben |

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
- Neue Seiten gehören in `resources/js/lib/nav.tsx`, sonst schlägt `SitemapTest` fehl.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-28 – Blueprint 0.17.0 und UI 0.18.0

| Punkt | Status |
| --- | --- |
| Blueprint 0.17.0 und `@eduksx/ui` 0.18.0 samt «Übernahme nötig» seit 0.14.0 | Im Test |
| Titelschrift Space Grotesk für die Stile Campus und Bühne: neues Paket, noch nicht freigegeben; bis dahin erscheint Inter | Offen |
| `.github/dependabot.yml` kennt nur GitHub Actions, die Konfiguration nennt auch Composer, npm und Docker | Offen |
| `docker/lokal.sh` (Blueprint, `[lokal]`): bisher nur `docker-lokal.ps1` | Offen |
| Seite «Einstellungen» blieb leer (#22), beim Prüfen gefunden, nicht vom Update verursacht | Im Test |

### Sitzung 2026-12-24 – Offenes aus dem Konzept

- Hilfe mit Bildern (#14), Löschfristen und Konten löschen (#6), Passkeys (#4, erster Teil).
- Offen: siehe Tabellen oben.

### Sitzung 2026-12-24 – Modul planner

- Blueprint angewendet, Modul `planner` nach Konzept und Prototyp umgesetzt, Docker-Image und Skript erstellt.
- Offen: siehe Tabellen oben.

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-24: PL8 Checkliste am Termin, PL9 Daten nicht zur Weiternutzung freigegeben.
- Entscheid 2026-12-24: `staffing` liegt im eigenen Repository EduKSX-Staffing (PL3), hier bleibt nur `planner` (PL7).
