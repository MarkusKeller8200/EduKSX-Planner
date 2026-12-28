# Betrieb – EduKSX-Planner

## Lokal mit Docker (Windows)

[`docker-lokal.ps1`](docker-lokal.ps1) holt `main`, führt auf Wunsch einen Branch oder Pull Request damit zusammen, baut das
Abbild und ersetzt den Container. Schlägt der Bau fehl, läuft der bisherige Container weiter.

| Aufruf | Wirkung |
| --- | --- |
| `.\docker-lokal.ps1` | Stand von `main` |
| `.\docker-lokal.ps1 -PullRequest 12` | `main` und Pull Request 12, nur auf diesem Rechner zusammengeführt |
| `… -PullRequest 12 -AufGitHubMergen` | dazu den Pull Request auf GitHub mergen, sobald die App läuft (braucht `gh`) |
| `… -Demo` | leere Instanz mit erfundenen Terminen füllen |
| `… -Port 4201`, `-OhneBrowser`, `-Konto name@schule.example` | anderer Port, ohne Browser, Anmeldename des ersten Kontos |

Blockiert Windows das Skript: `powershell -ExecutionPolicy Bypass -File .\docker-lokal.ps1`.

**Ohne Windows oder mit eigenen Änderungen:** `docker/lokal.sh` baut den ausgecheckten Stand und ersetzt danach den Container; unter
Windows in der Git Bash. `docker-lokal.ps1` ruft dieses Skript auf. Es holt nichts von GitHub.

| Aufruf | Wirkung |
| --- | --- |
| `bash docker/lokal.sh --ohne-pull` | bauen, sichern, Container ersetzen |
| `bash docker/lokal.sh --nur-bauen` | nur das Image bauen |
| `PLANNER_PORT=4201 bash docker/lokal.sh` | anderer Port |

Das erste Konto legt nur `docker-lokal.ps1` an, sonst: `docker exec --user www-data eduksx-planner php artisan planner:konto-anlegen
admin@schule.example Administration`. Container aus der Zeit vor `docker/lokal.sh` löst das Skript beim ersten Aufruf ab, die Daten bleiben.

**Einmalpasswort:** Beim ersten Start steht es in `%LOCALAPPDATA%\EduKSX-Planner-Einmalpasswort.txt`. Ist es in der Anwendung ersetzt,
löscht der nächste Aufruf des Skripts die Datei.

**Daten:** Volumes `eduksx-planner-db` (PostgreSQL und Sicherungen) und `eduksx-planner-daten` (`APP_KEY`). Ohne den `APP_KEY`
sind die zweiten Faktoren nicht mehr lesbar, darum beide zusammen sichern.

**Sicherung zurückspielen** (vor jedem Update entsteht eine, die letzten fünf bleiben):

```powershell
docker exec eduksx-planner-db ls /var/lib/postgresql/sicherung
docker stop eduksx-planner
docker exec eduksx-planner-db pg_restore -U planner -d planner --clean --if-exists /var/lib/postgresql/sicherung/<Datei>
docker start eduksx-planner
```

## Image auf einem Server

Das [Dockerfile](Dockerfile) ist für den Betrieb hinter einem Reverse Proxy mit HTTPS gebaut. Der Container migriert beim
Start, ergänzt Kataloge und führt den Zeitplan selbst aus. Ein Ablauf für TEST und PROD ist noch nicht festgelegt.

| Variable | Bedeutung |
| --- | --- |
| `APP_URL` | öffentliche Adresse mit `https://` |
| `APP_KEY` | Schlüssel; fehlt er, erzeugt der Container einen im Volume `storage` |
| `APP_ENV`, `APP_STUFE` | `production` (Vorgabe) und Stufe `dev`, `beta`, `rc` oder `stabil` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL 18; Schema `planner` |
| `EDUKSX_AUTH_LOCAL` | `true` erlaubt lokale Konten; in der Produktion verlangt der Core dafür eine zusätzliche Freigabe |
| `EDUKSX_ORGANIZATION_ID` | UUID der Schule |
| `EDUKSX_ERASURE_KEY` | Schlüssel des Löschregisters: einmal mit `php artisan eduksx:loeschregister --schluessel` erzeugen, dann `--einrichten` |
| `EDUKSX_ERASURE_PATH` | Ablage des Löschregisters, getrennt von den Sicherungen der Datenbank. Nach dem Zurückspielen einer Sicherung `php artisan eduksx:loeschregister --anwenden` ausführen |
| `PLANNER_EVENTS_TARGET_URL`, `PLANNER_EVENTS_SIGNING_KEYS` | Ziel (nur `https://`) und Schlüssel für Ereignisse; leer = aus |
| `PLANNER_FLOW_URL` | Adresse von EduKSX-Flow für Links auf Ablaufvorlagen |
| `PLANNER_ZEITPLAN` | `nein`, wenn der Zeitplan in einem eigenen Container läuft |

`APP_KEY`, `APP_PREVIOUS_KEYS`, `DB_PASSWORD` und `PLANNER_EVENTS_SIGNING_KEYS` gehen auch als Datei: `<NAME>_FILE=/run/secrets/…`.

## Befehle

| Befehl | Zweck |
| --- | --- |
| `php artisan planner:konto-anlegen <E-Mail> <Name> [--rolle=reader]` | Konto mit Startpasswort |
| `php artisan planner:demo` | erfundene Daten, nur in leerer Instanz und nie in der Produktion |
| `php artisan planner:aufraeumen` | Fristen anwenden (läuft täglich) |
| `php artisan planner:ereignisse-zustellen` | wartende Ereignisse senden (läuft jede Minute) |
