# syntax=docker/dockerfile:1
# ---------------------------------------------------------------------------
# Imagen de producción (API + web, worker y scheduler usan la misma).
# Desarrollo con recarga en caliente: compose.dev.yaml + docker/app/Dockerfile.dev
# ---------------------------------------------------------------------------

# ===== Etapa 1 · builder: compila extensiones e instala dependencias PHP =====
FROM dunglas/frankenphp:1.14.2-php8.4.29-alpine AS builder

# mbstring, dom, curl, opcache… ya vienen; aquí se compilan las que faltan.
RUN install-php-extensions pdo_pgsql redis intl zip bcmath pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Primero solo los manifiestos: si no cambian, Docker reutiliza esta capa.
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY src/ ./
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && rm -rf tests phpunit.xml package.json package-lock.json vite.config.js \
    && ln -sfn ../storage/app/public public/storage

# FrankenPHP trae la capacidad de abrir puertos < 1024. No hace falta (usamos el
# 8080) e impediría ejecutarlo con cap_drop: ALL. También se quitan los símbolos
# de depuración y se anotan las librerías del sistema que usa el resultado.
RUN setcap -r /usr/local/bin/frankenphp \
    && mkdir -p /out/bin /out/lib \
    && cp /usr/local/bin/php /usr/local/bin/frankenphp /out/bin/ \
    && cp -P /usr/local/lib/libphp.so /usr/local/lib/libwatcher-c.so.0* /out/lib/ \
    && scanelf --needed --nobanner --format '%n#p' --recursive /out /usr/local/lib/php/extensions \
        | tr ',' '\n' | sort -u \
        | grep -vE '^(libphp|libwatcher-c|libc\.musl)' \
        | sed 's/^/so:/' > /out/runtime-deps

# ===== Etapa 2 · assets: compila CSS y JS con Node (no llega a la imagen final) =====
FROM node:22-alpine AS assets
WORKDIR /app
COPY src/package.json src/package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY src/vite.config.js ./
COPY src/resources ./resources
COPY src/app ./app
# Vite importa el JS de Livewire y Tailwind lee las vistas de paginación.
COPY --from=builder /app/vendor/livewire ./vendor/livewire
COPY --from=builder /app/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN npm run build

# ===== Etapa 3 · runtime: Alpine limpio, sin compiladores, Composer, Node ni git =====
FROM alpine:3.25.1 AS runtime

COPY --from=builder /out/runtime-deps /tmp/runtime-deps
RUN xargs apk add --no-cache ca-certificates < /tmp/runtime-deps \
    && rm /tmp/runtime-deps \
    && addgroup -S -g 10001 appuser \
    && adduser -S -D -H -u 10001 -G appuser -s /sbin/nologin appuser

COPY --from=builder /out/bin/ /usr/local/bin/
COPY --from=builder /out/lib/ /usr/local/lib/
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY --from=builder /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/app/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=0555 docker/app/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /app

# El código es de root y solo lectura para la app: ni un fallo de seguridad
# podría modificarlo. appuser solo escribe donde Laravel lo necesita.
COPY --from=builder /app/ ./
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/app/public storage/app/private storage/framework storage/logs bootstrap/cache /run/app-key \
    && chown -R appuser:appuser storage bootstrap/cache /run/app-key \
    && chmod 0700 /run/app-key

ENV XDG_CONFIG_HOME=/tmp/config XDG_DATA_HOME=/tmp/data

USER appuser
EXPOSE 8080
ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
