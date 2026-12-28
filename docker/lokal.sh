#!/usr/bin/env bash
# EduKSX-Planner auf dem eigenen Rechner in Docker bauen und starten (#26), http://localhost:4200. Nur mit erfundenen
# Daten, nie für TEST oder PROD. Unter Windows in der Git Bash oder über docker-lokal.ps1.
#
#   bash docker/lokal.sh --ohne-pull    ausgecheckten Stand bauen, danach den Container ersetzen
#   bash docker/lokal.sh --nur-bauen    nur das Image bauen, der laufende Container bleibt unberührt
#
# Vertrag für Werkzeuge, die alle Module gleich bedienen (docs/GITHUB-ABLAUF.md §6 «Lokal in Docker»):
#   - keine Rückfrage, keine Tests und Prüfungen, nichts von GitHub holen
#   - schlägt das Bauen fehl, läuft der bisherige Container weiter; die Daten in den Volumes bleiben immer
#   - Rückgabewert 0 nur, wenn der Container gesund läuft (bei --nur-bauen: wenn das Image gebaut ist)
#   - letzte Zeile bei Erfolg: «Bereit: <Adresse> (Stand <Commit>)» bzw. «Gebaut: Stand <Commit>»
#
# Freiwillig über Umgebungsvariablen:
#   PLANNER_PORT=4201    anderer Port (ohne Angabe wie der bisherige Container, sonst 4200)
#   LOKAL_BUILD=<SHA>    Commit für die Versionsanzeige (Vorgabe: der ausgecheckte)
#
# Das erste Konto legt docker-lokal.ps1 an, sonst von Hand:
#   docker exec --user www-data eduksx-planner php artisan planner:konto-anlegen admin@schule.example Administration
set -euo pipefail

PROJEKT=eduksx-planner
APP=eduksx-planner
DB=eduksx-planner-db
VOLUME_DATEN=eduksx-planner-daten
VOLUME_DB=eduksx-planner-db
KENNUNG=ch.eduksx.abbild=planner
# Git Bash soll Pfade in Docker-Befehlen nicht in Windows-Pfade umschreiben
export MSYS_NO_PATHCONV=1

fehler() {
    printf '\n[Fehler] %s\n' "$*" >&2
    exit 1
}

vorhanden() {
    docker container inspect "$1" > /dev/null 2>&1
}

# compose: vom Compose-Projekt; alt: gleicher Name, ohne Compose und mit unserem Volume (docker-lokal.ps1 bis 0.1.0)
herkunft() {
    local projekt volumes
    projekt="$(docker container inspect -f '{{index .Config.Labels "com.docker.compose.project"}}' "$1")"
    volumes="$(docker container inspect -f '{{range .Mounts}}{{println .Name}}{{end}}' "$1")"
    if [ "$projekt" = "$PROJEKT" ]; then
        echo compose
    elif [ -z "$projekt" ] && grep -qx "$2" <<< "$volumes"; then
        echo alt
    else
        echo fremd
    fi
}

# Vor jedem Update; die letzten fünf Sicherungen bleiben im Volume der Datenbank
sichern() {
    local datei i
    docker start "$DB" > /dev/null || return 1
    for ((i = 0; i < 60; i++)); do
        docker exec "$DB" pg_isready -q -h 127.0.0.1 -U planner -d planner && break
        sleep 1
    done
    datei="planner-$(date +%Y%m%d-%H%M%S).dump"
    docker exec "$DB" sh -c "mkdir -p /var/lib/postgresql/sicherung && cd /var/lib/postgresql/sicherung && pg_dump -U planner -Fc -f $datei planner && ls -1t | tail -n +6 | xargs -r rm -f" || return 1
    echo "Gesichert: $datei (im Volume «$VOLUME_DB»)"
}

main() {
    local nur_bauen=nein stand name volume alte=() adresse
    case "${1:-}" in
        --ohne-pull | "") ;;
        --nur-bauen) nur_bauen=ja ;;
        *) fehler "Unbekannte Angabe: $1 (erlaubt: --ohne-pull, --nur-bauen)" ;;
    esac

    cd "$(dirname "${BASH_SOURCE[0]}")/.."
    command -v git > /dev/null || fehler "Git fehlt: https://git-scm.com"
    command -v docker > /dev/null || fehler "Docker fehlt: https://www.docker.com/products/docker-desktop/"
    docker info > /dev/null 2>&1 || fehler "Docker läuft nicht. Bitte Docker Desktop starten."

    export LOKAL_BUILD="${LOKAL_BUILD:-$(git rev-parse HEAD)}"
    stand="${LOKAL_BUILD:0:7}"
    if [ -z "${PLANNER_PORT:-}" ]; then
        PLANNER_PORT="$(docker container inspect -f '{{range (index .HostConfig.PortBindings "80/tcp")}}{{.HostPort}}{{end}}' "$APP" 2> /dev/null || true)"
    fi
    export PLANNER_PORT="${PLANNER_PORT:-4200}"
    local compose=(docker compose -p "$PROJEKT" -f docker/compose.lokal.yaml)

    echo "Image bauen (Stand $stand, beim ersten Mal einige Minuten) …"
    "${compose[@]}" build app || fehler "Bauen fehlgeschlagen. Ein bisheriger Container bleibt unverändert."
    if [ "$nur_bauen" = ja ]; then
        echo "Gebaut: Stand $stand"
        return 0
    fi

    for name in "$APP" "$DB"; do
        vorhanden "$name" || continue
        if [ "$name" = "$APP" ]; then volume="$VOLUME_DATEN"; else volume="$VOLUME_DB"; fi
        case "$(herkunft "$name" "$volume")" in
            compose) ;;
            alt) alte+=("$name") ;;
            *) fehler "Es gibt schon einen Container «$name», den dieses Skript nicht angelegt hat. Zuerst anhalten und umbenennen: docker stop $name, docker rename $name $name-alt" ;;
        esac
    done

    if vorhanden "$APP" && vorhanden "$DB"; then
        echo "Sicherung vor dem Update …"
        sichern || fehler "Die Sicherung ist fehlgeschlagen. Der bisherige Container bleibt unverändert."
    fi
    if [ "${#alte[@]}" -gt 0 ]; then
        echo "Bisherige Container ohne Compose ablösen, die Daten in den Volumes bleiben …"
        docker stop "${alte[@]}" > /dev/null && docker rm "${alte[@]}" > /dev/null \
            || fehler "Die bisherigen Container lassen sich nicht ablösen: ${alte[*]}"
        docker network rm eduksx-planner > /dev/null 2>&1 || true
    fi
    docker volume create "$VOLUME_DATEN" > /dev/null && docker volume create "$VOLUME_DB" > /dev/null \
        || fehler "Die Volumes für die Daten lassen sich nicht anlegen."

    echo "Container ersetzen …"
    PLANNER_DB_PASSWORT="$(od -An -N24 -tx1 /dev/urandom | tr -d ' \n')"
    export PLANNER_DB_PASSWORT
    if ! "${compose[@]}" up -d --wait --wait-timeout 180 db; then
        "${compose[@]}" logs --tail=40 db >&2 || true
        fehler "Die Datenbank startet nicht, Protokoll oben."
    fi
    # Ein bestehendes Volume kennt noch das Passwort des letzten Aufrufs
    docker exec -i "$DB" psql -q -U planner -d planner -v ON_ERROR_STOP=1 <<< "alter role planner password '$PLANNER_DB_PASSWORT';" \
        || fehler "Das Passwort der Datenbank lässt sich nicht setzen."
    if ! "${compose[@]}" up -d --no-build --no-deps --force-recreate --wait --wait-timeout 300 app; then
        "${compose[@]}" logs --tail=60 app >&2 || true
        fehler "Der Container startet nicht oder ist nicht gesund, Protokoll oben. Ist der Port $PLANNER_PORT belegt? Dann PLANNER_PORT=4201 setzen."
    fi

    # Abgelöste Images dieses Moduls entfernen, andere bleiben
    docker image prune -f --filter "label=$KENNUNG" > /dev/null 2>&1 || true

    adresse="$(docker port "$APP" 80 | head -n 1)"
    echo "Bereit: http://localhost:${adresse##*:} (Stand $stand)"
}

# In einer Zeile mit exit: Die Datei darf sich ändern, während sie läuft
main "$@"; exit
