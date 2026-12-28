# EduKSX-Planner – Produktions-Image (Aufbau wie EduKSX-Registry)
# Build: Composer + Node bauen Abhängigkeiten und Frontend; Laufzeit: PHP 8.6 + Apache, Datenbank PostgreSQL 18.
# Basis-Images per Digest festgelegt; neue Stände schlägt Dependabot als PR vor (.github/dependabot.yml, «docker»).

# ---------- Werkzeuge für den Build ----------
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM node:26-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS node

# ---------- Build ----------
FROM php:8.6-cli@sha256:a0db6ef9e38b73a8f87ea30c1797bbb7425f4213488c98d43a25d989916b0a50 AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*
# mbstring liegt dem Image ab PHP 8.6 nicht mehr bei; ohne mb_ereg braucht es keine weiteren Pakete
RUN docker-php-ext-configure mbstring --disable-mbregex \
    && docker-php-ext-install mbstring

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app

# PHP-Abhängigkeiten ohne Entwicklungswerkzeuge; pdo_pgsql gibt es erst im Laufzeit-Image, der Build braucht es nicht.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-req=ext-pdo_pgsql

# Frontend-Abhängigkeiten
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

# Quellcode, Autoloader, Frontend-Build
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && php artisan package:discover --ansi \
    && npm run build \
    && rm -rf node_modules

# ---------- Laufzeit ----------
FROM php:8.6-apache@sha256:e3165d36189834070b41574d388dbd831cc5ecfefe0e925e2bcc49dfdf42fca5 AS app

# PostgreSQL und mbstring (ab PHP 8.6 nicht mehr im Image)
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure mbstring --disable-mbregex \
    && docker-php-ext-install mbstring pdo_pgsql

# «zz-planner.conf» lädt nach security.conf von Debian. Kopfzeilen, die auch eduksx/core setzt, genau einmal: die aus
# PHP entfernen und für alle Antworten setzen (auch statische Dateien und Fehler). HSTS nur über HTTPS (hinter dem
# Proxy: X-Forwarded-Proto). Nicht ins Zugriffsprotokoll: /version.json (alle 5 Minuten) und /ical/… – die Adresse
# eines Abos ist ein Zugangsschlüssel.
RUN a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's#^(\s*CustomLog \S+ )combined$#\1combined env=!stumm#' /etc/apache2/sites-available/000-default.conf \
    && grep -q 'env=!stumm' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        'ServerName localhost' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        'SetEnvIf Request_URI "^/(version\.json$|ical/)" stumm' \
        '<Directory /var/www/html/public>' \
        '    AllowOverride All' \
        '</Directory>' \
        'Header onsuccess unset X-Content-Type-Options' \
        'Header always set X-Content-Type-Options "nosniff"' \
        'Header onsuccess unset Referrer-Policy' \
        'Header always set Referrer-Policy "strict-origin-when-cross-origin"' \
        'Header onsuccess unset Permissions-Policy' \
        'Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()"' \
        'Header onsuccess unset Strict-Transport-Security' \
        'Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains" "expr=%{req:X-Forwarded-Proto} =~ /^https$/ || %{HTTPS} =~ /^on$/"' \
        > /etc/apache2/conf-enabled/zz-planner.conf \
    && apache2ctl -t \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php=Off' \
        'upload_max_filesize=2M' \
        'post_max_size=4M' \
        'memory_limit=256M' \
        'opcache.enable=1' \
        'opcache.validate_timestamps=0' \
        > "$PHP_INI_DIR/conf.d/planner.ini"

WORKDIR /var/www/html
COPY --from=build /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/planner-entrypoint
RUN chmod +x /usr/local/bin/planner-entrypoint

# Stand des Images aus dem Build; die Stufe (dev, beta, rc, stabil) setzt jede Umgebung selbst (APP_STUFE)
ARG PLANNER_BUILD=""
ARG APP_VERSION=""
ENV PLANNER_BUILD=$PLANNER_BUILD \
    APP_VERSION=$APP_VERSION \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_SECURE_COOKIE=true

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --start-interval=2s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/up") === false ? 1 : 0);'

ENTRYPOINT ["planner-entrypoint"]
CMD ["apache2-foreground"]
