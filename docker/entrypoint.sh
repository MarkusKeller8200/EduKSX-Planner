#!/bin/sh
# Startskript des Containers; läuft bei jedem Start, auch nach jedem Update.
set -e
cd /var/www/html

# storage/ ist ein Volume: Ordner sicherstellen
mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

# Geheimnisse aus Dateien: NAME_FILE=/pfad setzt NAME auf den Inhalt der Datei (Docker Secrets)
for name in APP_KEY APP_PREVIOUS_KEYS DB_PASSWORD PLANNER_EVENTS_SIGNING_KEYS; do
    file="$(printenv "${name}_FILE" || true)"
    [ -n "$file" ] || continue
    [ -r "$file" ] || { echo "[planner] ${name}_FILE ist nicht lesbar." >&2; exit 1; }
    value="$(cat "$file")"
    export "$name=$value"
done

# APP_KEY aus der Umgebung, sonst einmalig erzeugen und im Volume behalten. Mit ihm sind die zweiten Faktoren verschlüsselt.
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s storage/app/.app_key ]; then
        (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/.app_key)
        echo "[planner] Neuer APP_KEY erzeugt (storage/app/.app_key im Volume, bitte mitsichern)."
    fi
    APP_KEY="$(cat storage/app/.app_key)"
    export APP_KEY
fi

# PostgreSQL abwarten (höchstens 2 Minuten)
i=0
until php -r '
    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "127.0.0.1", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "planner");
    try { new PDO($dsn, getenv("DB_USERNAME") ?: "planner", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); } catch (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }
' 2> /tmp/db-fehler; do
    i=$((i + 1))
    if [ "$i" -ge 60 ]; then
        echo "[planner] PostgreSQL nicht erreichbar (${DB_HOST:-127.0.0.1}:${DB_PORT:-5432}):" >&2
        cat /tmp/db-fehler >&2
        exit 1
    fi
    sleep 2
done

php artisan optimize --no-ansi
php artisan migrate --force --no-ansi
php artisan planner:einrichten --no-ansi

chown -R www-data:www-data storage bootstrap/cache

# Zeitplan (Meldungen zustellen, aufräumen) im selben Container; PLANNER_ZEITPLAN=nein, wenn er anderswo läuft
if [ "${PLANNER_ZEITPLAN:-ja}" = "ja" ] && [ "${1:-}" = "apache2-foreground" ]; then
    (
        while :; do
            su -s /bin/sh www-data -c 'exec php artisan schedule:work --no-ansi' > /dev/null || true
            sleep 10
        done
    ) &
fi

exec "$@"
