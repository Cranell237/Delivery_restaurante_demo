# Delivery_restaurante_demo

Plataforma SaaS de **pedidos en línea para restaurantes** (entrega a domicilio y retiro en local). Cada restaurante tiene su propia tienda en un subdominio. Proyecto académico construido con **Laravel 13 + PostgreSQL 16 + Breeze + Tailwind CSS v4**, todo dockerizado.

- Requerimientos: [`docs/`](docs/) (visión, infraestructura, funcionales, reglas de negocio, no funcionales, modelo de datos, historias de usuario)
- Avance: [`requerimientos.md`](requerimientos.md)

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (`php:8.4-cli-alpine`) |
| Base de datos | PostgreSQL 16 |
| Autenticación | Laravel Breeze (Blade + Alpine.js) |
| CSS | Tailwind CSS v4 (`@tailwindcss/vite`) |
| Frontend build | Vite 8 + Node 22 |
| Colas / tareas | `queue:work` + `schedule:work` |
| Correo (dev) | Mailpit |

## Requisitos previos

- **Docker Desktop** en ejecución. No hace falta tener PHP, Composer ni Node instalados.
- Puertos libres: `8002` (app), `5175` (Vite), `5435` (PostgreSQL), `8026` y `1026` (Mailpit).

## Instalación

```bash
git clone <url-del-repositorio>
cd Delivery_restaurante_demo

# 1. Construir la imagen PHP
docker compose build

# 2. Instalar dependencias PHP (en el volumen vendor)
docker compose run --rm -T app composer install

# 3. Configurar el entorno
cp src/.env.example src/.env
docker compose run --rm -T app php artisan key:generate

# 4. Levantar los servicios
docker compose up -d

# 5. Crear las tablas y los datos demo
docker compose exec -T app php artisan migrate --seed
```

El servicio `vite` ejecuta `npm install` y `npm run dev` automáticamente.

### (Opcional) Autocompletado en el IDE
`vendor/` vive en un volumen de Docker. Para que el editor reconozca las clases de Laravel:
```bash
docker compose cp app:/var/www/html/vendor/. src/vendor
```

## URLs

| URL | Uso |
|---|---|
| http://localhost:8002 | Aplicación (dominio central) |
| http://localhost:5175 | Servidor de desarrollo de Vite |
| http://localhost:8026 | Bandeja de correos (Mailpit) |
| `localhost:5435` | PostgreSQL (`delivery_demo` / `delivery` / `secret`) |

## Restaurantes y usuarios demo

Cada restaurante vive en su subdominio: `http://{slug}.localhost:8002` (los navegadores resuelven `*.localhost` sin tocar el archivo hosts). Todos los usuarios demo tienen la contraseña **`password`**.

| Restaurante | URL | Usuarios |
|---|---|---|
| Pizzería Don Mario | http://pizzeria.localhost:8002 | `admin@pizzeria.test`, `staff@pizzeria.test`, `courier@pizzeria.test`, `cliente@pizzeria.test` |
| Sushi Nikko | http://sushi.localhost:8002 | `admin@sushi.test`, `staff@sushi.test`, `courier@sushi.test`, `cliente@sushi.test` |

- El email es único **por restaurante**: un usuario de `sushi` no puede entrar en `pizzeria`.
- Después del login: admin/staff → tablero de pedidos; courier → mis entregas; cliente → menú.
- En el dominio central (http://localhost:8002) se registra un restaurante nuevo; queda en `{nombre-en-slug}.localhost:8002`.

## Comandos útiles

```bash
docker compose ps                                   # estado de los servicios
docker compose logs -f app                          # logs en vivo
docker compose exec -T app php artisan <comando>    # artisan
docker compose exec -T app php artisan test         # tests
docker compose exec -T vite npm <comando>           # npm
docker compose exec -T db psql -U delivery -d delivery_demo
docker compose down                                 # detener (conserva datos)
docker compose down -v                              # reset total (borra la BD)
```

## Troubleshooting

| Problema | Solución |
|---|---|
| `the input device is not a TTY` | Agregar `-T` a `docker compose exec/run` |
| `Failed opening vendor/autoload.php` | `docker compose run --rm -T app composer install` |
| VS Code: `Undefined type 'Illuminate\...'` | `docker compose cp app:/var/www/html/vendor/. src/vendor` y recargar la ventana |
| Página sin estilos | Verificar que `vite` esté corriendo (`docker compose logs vite`) y hacer Ctrl+F5 |
| Cambios en `.env` no se aplican | `docker compose restart app queue scheduler` |
| Puerto ocupado | Cambiar el puerto del host en `docker-compose.yml` (para Vite, también en `src/vite.config.js`) |
