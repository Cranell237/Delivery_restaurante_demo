#!/bin/sh
# Prepara Laravel y arranca el proceso del contenedor (web, worker, scheduler o migrate).
set -eu

KEY_FILE=/run/app-key/app.key

# APP_KEY vacía en .env: el servicio "migrate" genera una la primera vez y la
# guarda en un volumen privado que los demás servicios montan en solo lectura.
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s "$KEY_FILE" ]; then
        if [ "${APP_KEY_WRITER:-false}" != "true" ]; then
            echo "Falta APP_KEY y todavía no existe $KEY_FILE" >&2
            exit 1
        fi
        (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE")
        echo "APP_KEY generada en el volumen app_key"
    fi
    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY
fi

# storage/ y bootstrap/cache son tmpfs (memoria): se recrean en cada arranque.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/fonts

# Configuración, rutas, eventos y vistas en caché.
php artisan optimize --quiet

exec "$@"
