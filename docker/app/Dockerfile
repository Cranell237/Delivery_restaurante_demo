# Imagen PHP para app, queue y scheduler (sin Node: eso lo hace el servicio vite)
FROM php:8.4-cli-alpine

# Librerías del sistema + extensiones PHP que necesita Laravel con PostgreSQL
RUN apk add --no-cache git unzip libpq-dev icu-dev libzip-dev oniguruma-dev \
    && docker-php-ext-install pdo pdo_pgsql intl zip opcache bcmath pcntl

# Opcache: acelera PHP pero detecta al instante los cambios en los archivos
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=1'; \
        echo 'opcache.validate_timestamps=1'; \
        echo 'opcache.revalidate_freq=0'; \
        echo 'opcache.memory_consumption=256'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Composer copiado desde su imagen oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
EXPOSE 8000
