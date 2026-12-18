# 01 · Infraestructura

> Se basa en el proyecto base `unidad3-saas-demo` (ver [ANALISIS_PROYECTO_BASE](ANALISIS_PROYECTO_BASE.md)) y corrige los puntos débiles que se detectaron ahí.
> **Regla de oro:** todo se ejecuta dentro de Docker. No se instala PHP, Composer ni Node en la máquina local.

---

## 1. Stack

| Componente | Versión / Detalle | Motivo |
|---|---|---|
| Laravel | 13 | Igual que el proyecto base |
| PHP | 8.4 (`php:8.4-cli-alpine`) | Enums, readonly y atributos `#[Fillable]` |
| Base de datos | PostgreSQL 16 (`postgres:16-alpine`) | Transacciones, `lockForUpdate`, índices parciales y `CHECK` |
| Autenticación | Laravel Breeze 2.x (Blade + Alpine) | Login, registro, recuperación de contraseña y perfil |
| Reactividad | Livewire 4 | Carrito, tablero de pedidos y seguimiento sin recargar la página |
| CSS | Tailwind CSS v4 (`@tailwindcss/vite`) | Sintaxis `@import 'tailwindcss'`, **sin** `tailwind.config.js` |
| Build frontend | Vite 8 + Node 22 | HMR en desarrollo |
| Colas | Driver `database` + worker `queue:work` | Correos, notificaciones y tareas en segundo plano |
| Scheduler | `schedule:work` | Rechazo automático de pedidos y limpieza |
| Correo (dev) | Mailpit (`axllent/mailpit`) | Ver en el navegador los correos que se envían |
| Idioma | `APP_LOCALE=es`, `laravel-lang/common` | Interfaz en español |
| Calidad | Laravel Pint (PSR-12) + PHPUnit 12 | Estilo de código y pruebas |
| Control de versiones | Git, con un commit por fase | El proyecto base no tenía repositorio |

## 2. Estructura del repositorio

```
Delivery_restaurante_demo/
├── docs/                       # documentación de requerimientos (este directorio)
├── requerimientos.md           # checklist [x]/[ ] = fuente de verdad del avance
├── README.md                   # instalación en un equipo nuevo + troubleshooting
├── CLAUDE.md / .windsurfrules  # reglas para el asistente de IA
├── compose.dev.yaml
├── docker/app/Dockerfile
├── .dockerignore
├── .gitignore
└── src/                        # aplicación Laravel 13
```

> **Despliegue endurecido:** `compose.yaml` + `Dockerfile` (multi-etapa, sin root, Redis, red interna). Ver el [README](../README.md#despliegue-en-una-máquina-limpia). Lo que sigue describe el entorno de desarrollo.

## 3. Servicios Docker (`compose.dev.yaml`)

Prefijo de contenedores: `delivery-`. **Puertos del host distintos a los del proyecto base** (`8001/5174/5434`) para que ambos puedan correr a la vez.

| Servicio | Imagen | Puerto host → contenedor | Comando | Prioridad |
|---|---|---|---|---|
| `app` | build `docker/app/Dockerfile` | `8002 → 8000` | `php artisan serve --host=0.0.0.0 --port=8000` | Must |
| `vite` | `node:22-alpine` | `5175 → 5175` | `npm install && npm run dev -- --host 0.0.0.0` | Must |
| `db` | `postgres:16-alpine` | `5435 → 5432` | — (healthcheck `pg_isready`) | Must |
| `queue` | misma imagen que `app` | — | `php artisan queue:work --tries=3 --backoff=10` | Must |
| `scheduler` | misma imagen que `app` | — | `php artisan schedule:work` | Must |
| `mailpit` | `axllent/mailpit` | `8026 → 8025` (UI), `1026 → 1025` (SMTP) | — | Should |

Requisitos de infraestructura:

| ID | Requisito |
|---|---|
| INF-01 | `app`, `queue` y `scheduler` arrancan solo cuando `db` está `service_healthy` |
| INF-02 | Volumen `pgdata` para que los datos de Postgres persistan |
| INF-03 | Volúmenes `vendor` y `node_modules` montados encima del bind mount `./src` (rendimiento en Windows) |
| INF-04 | Variables `DB_*` inyectadas por `environment` (`DB_HOST=db`, `DB_PORT=5432`) |
| INF-05 | `PHP_CLI_SERVER_WORKERS=4` en `app` |
| INF-06 | Opcache con `validate_timestamps=1` y `revalidate_freq=0` |
| INF-07 | Node se instala **solo** en el servicio `vite`; no se instala en la imagen PHP (mejora sobre el proyecto base) |
| INF-08 | `queue` y `scheduler` usan `restart: unless-stopped` |
| INF-09 | Variables de correo: `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025` |
| INF-10 | Nombres de la BD: `delivery_demo` / usuario `delivery` / password `secret` (solo para desarrollo) |
| INF-11 | Después de `docker compose -f compose.dev.yaml down && up -d` los datos siguen ahí (debe verificarse) |

## 4. Dockerfile (`docker/app/Dockerfile`)

```dockerfile
FROM php:8.4-cli-alpine
RUN apk add --no-cache git unzip libpq-dev icu-dev libzip-dev oniguruma-dev \
    && docker-php-ext-install pdo pdo_pgsql intl zip opcache bcmath pcntl
RUN { echo 'opcache.enable=1'; echo 'opcache.enable_cli=1';
      echo 'opcache.validate_timestamps=1'; echo 'opcache.revalidate_freq=0';
      echo 'opcache.memory_consumption=256'; } > /usr/local/etc/php/conf.d/opcache.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
EXPOSE 8000
```

- `bcmath` se usa para calcular montos con precisión.
- `pcntl` permite que `queue:work` se detenga de forma ordenada.

## 5. Vite (`src/vite.config.js`)

La configuración es igual a la del proyecto base, pero con el puerto **5175**:
- `host: '0.0.0.0'`, `port: 5175`, `strictPort: true`
- `origin: 'http://localhost:5175'`, `cors: true`
- `hmr: { host: 'localhost', port: 5175 }`
- `watch: { usePolling: true, interval: 1000, ignored: [vendor, node_modules, storage, public] }`

## 6. Configuración de entorno

| ID | Requisito |
|---|---|
| ENV-01 | `.env.example` ya viene configurado para pgsql y Docker (corrige el punto débil del proyecto base, que tenía sqlite) |
| ENV-02 | `APP_URL=http://localhost:8002`, `APP_LOCALE=es`, `APP_FAKER_LOCALE=es_ES` |
| ENV-03 | `CENTRAL_DOMAIN=localhost` → `config('app.central_domain')`; el middleware de tenant compara contra este valor (corrige el bug de `127.0.0.1`) |
| ENV-04 | `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` |
| ENV-05 | `SESSION_DOMAIN=null`: la sesión es independiente en cada subdominio |
| ENV-06 | `.env` nunca se commitea; `.env.example` sí |
| ENV-07 | Valores del negocio por defecto en `config/delivery.php` (minutos para aceptar un pedido, intervalo de polling, prefijo del código de pedido) |

## 7. Comandos estándar (en Windows usar `-T`)

```bash
docker compose -f compose.dev.yaml build
docker compose -f compose.dev.yaml run --rm -T app composer install
docker compose -f compose.dev.yaml run --rm -T app php artisan key:generate
docker compose -f compose.dev.yaml up -d
docker compose -f compose.dev.yaml exec -T app php artisan migrate --seed
docker compose -f compose.dev.yaml exec -T app php artisan test
docker compose -f compose.dev.yaml exec -T app ./vendor/bin/pint
docker compose -f compose.dev.yaml exec -T db psql -U delivery -d delivery_demo
docker compose -f compose.dev.yaml logs -f queue
docker compose -f compose.dev.yaml down        # detener
docker compose -f compose.dev.yaml down -v     # reset total
```

## 8. URLs de desarrollo

| URL | Uso |
|---|---|
| `http://localhost:8002` | Dominio central: landing y registro de restaurantes |
| `http://{slug}.localhost:8002` | Tienda del restaurante (menú, carrito) y paneles |
| `http://localhost:5175` | Servidor de desarrollo de Vite |
| `http://localhost:8026` | Bandeja de correos de Mailpit |

## 9. Documentación obligatoria

| ID | Requisito |
|---|---|
| DOC-01 | El `README.md` incluye: stack, requisitos previos y puertos, instalación paso a paso **con `migrate --seed`**, credenciales demo, comandos útiles y una tabla de troubleshooting |
| DOC-02 | Los puertos están documentados en **un solo lugar** y coinciden con `compose.dev.yaml` |
| DOC-03 | `requerimientos.md` se actualiza al terminar cada ítem |
| DOC-04 | Cada fase termina con un commit de git |
