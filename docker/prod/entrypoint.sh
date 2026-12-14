#!/bin/sh
set -e

# L'hébergeur indique le port à écouter dans la variable PORT
export SERVER_NAME=":${PORT:-10000}"

# En-têtes de sécurité ajoutés à toutes les réponses
export CADDY_SERVER_EXTRA_DIRECTIVES='header {
    X-Content-Type-Options nosniff
    X-Frame-Options SAMEORIGIN
    Referrer-Policy strict-origin-when-cross-origin
    Strict-Transport-Security "max-age=31536000"
}'

# Migrations de base de données : plusieurs essais, car la base gratuite
# peut mettre quelques secondes à se réveiller.
attempt=1
until php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration; do
    if [ "$attempt" -ge 5 ]; then
        echo "Migrations impossibles après $attempt essais : arrêt." >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    echo "Base indisponible, nouvel essai dans 5 secondes..." >&2
    sleep 5
done

exec docker-php-entrypoint --config /etc/frankenphp/Caddyfile --adapter caddyfile
