# Delivery_restaurante_demo

Plataforma SaaS de **pedidos en línea para restaurantes** (entrega a domicilio y retiro en local). Cada restaurante tiene su propia tienda en un subdominio, con su menú, su personal y sus pedidos aislados del resto. Proyecto académico construido con **Laravel 13 + PostgreSQL 16 + Livewire 4 + Tailwind CSS v4**, todo dockerizado.

- Requerimientos: [`docs/`](docs/) (visión, infraestructura, funcionales, reglas de negocio, no funcionales, modelo de datos, historias de usuario)
- Avance por fase: [`requerimientos.md`](requerimientos.md)

## Funcionalidades

| Rol | Qué puede hacer |
|---|---|
| **Visitante** (dominio central) | Registrar un restaurante nuevo, que queda en `{nombre}.localhost:8002` |
| **Cliente** | Ver el menú (abierto/cerrado según horario), armar el carrito con extras y notas, pagar en efectivo (con vuelto) o con tarjeta simulada, seguir el pedido en vivo, ver "Mis pedidos", cancelar mientras está pendiente, guardar direcciones |
| **Operador** (staff) | Tablero de pedidos en tiempo real (aceptar con minutos de preparación, rechazar con motivo, avanzar estados, asignar repartidor), historial con filtros, campana de pedidos nuevos, pausar la tienda |
| **Repartidor** | "Mis entregas" en el celular: dirección, llamar, abrir en mapa, cuánto cobrar, salir a entregar, entregado / no se pudo entregar |
| **Administrador** | Todo lo del operador + dashboard (ventas, ticket promedio, top de productos, ventas por día), menú con categorías, productos, fotos, modificadores y **stock** (se descuenta con cada pedido y vuelve si se rechaza o cancela), horarios, zonas de reparto, pagos aceptados y usuarios del personal |
| **Sistema** | Correos al cliente en cada etapa (por cola), aviso al personal de cada pedido nuevo, rechazo automático de pedidos que nadie acepta en 10 minutos (scheduler) |

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (`php:8.4-cli-alpine`) |
| Base de datos | PostgreSQL 16 |
| Autenticación | Laravel Breeze (Blade + Alpine.js) |
| Reactividad | Livewire 4 (`wire:poll` para el tiempo real) |
| CSS / íconos | Tailwind CSS v4 (`@tailwindcss/vite`) / Material Symbols |
| Frontend build | Vite 8 + Node 22 |
| Colas / tareas | `queue:work` (base de datos) + `schedule:work` |
| Correo (dev) | Mailpit |

## Requisitos previos

- **Docker Desktop** en ejecución. No hace falta tener PHP, Composer ni Node instalados.
- Los puertos de la tabla siguiente libres en tu equipo.

## Puertos y URLs

Único lugar donde se documentan; coinciden con `docker-compose.yml`.

| Servicio | Puerto del host | URL / acceso |
|---|---|---|
| `app` (Laravel) | **8002** | http://localhost:8002 (dominio central) y http://{slug}.localhost:8002 (restaurantes) |
| `vite` | **5175** | http://localhost:5175 (servidor de desarrollo, lo usa la app) |
| `db` (PostgreSQL) | **5435** | `localhost:5435` · BD `delivery_demo` · usuario `delivery` · clave `secret` (tests: `delivery_test`) |
| `mailpit` | **8026** (web) / **1026** (SMTP) | http://localhost:8026 — bandeja donde llegan todos los correos |
| `queue`, `scheduler` | — | Sin puerto: procesan la cola y las tareas programadas |

## Instalación

```bash
git clone https://github.com/Cranell237/Delivery_restaurante_demo.git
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

# 6. Enlazar el almacenamiento público (logos y fotos de productos)
docker compose exec -T app php artisan storage:link
```

Los datos demo incluyen **imágenes**: logo, portada y fotos de los productos de cada restaurante demo, guardadas en `src/database/seeders/images/{slug}/` (créditos en `CREDITOS.md` de esa carpeta). Las copia `DemoImagesSeeder` al disco público sin pisar las que suba el admin; para volver a aplicarlas: `docker compose exec -T app php artisan db:seed --class=DemoImagesSeeder`. La foto de fondo de las pantallas de acceso está en `src/public/images/login-bg.jpg`.

El servicio `vite` ejecuta `npm install` y `npm run dev` automáticamente. Los datos se guardan en un volumen de Docker: sobreviven a `docker compose down` y `up -d`.

### (Opcional) Autocompletado en el IDE
`vendor/` vive en un volumen de Docker. Para que el editor reconozca las clases de Laravel:
```bash
docker compose cp app:/var/www/html/vendor/. src/vendor
```

## Restaurantes y usuarios demo

Cada restaurante vive en su subdominio: `http://{slug}.localhost:8002` (los navegadores resuelven `*.localhost` sin tocar el archivo hosts). Todos los usuarios demo tienen la contraseña **`password`**.

| Restaurante | URL | Usuarios |
|---|---|---|
| Pizzería Don Mario | http://pizzeria.localhost:8002 | `admin@pizzeria.test`, `staff@pizzeria.test`, `courier@pizzeria.test`, `cliente@pizzeria.test` |
| Sushi Nikko | http://sushi.localhost:8002 | `admin@sushi.test`, `staff@sushi.test`, `courier@sushi.test`, `cliente@sushi.test` |

- El email es único **por restaurante**: un usuario de `sushi` no puede entrar en `pizzeria`.
- Después del login: admin/operador → tablero de pedidos; repartidor → mis entregas; cliente → menú.
- Cada restaurante trae menú con modificadores, zonas de reparto, una dirección para el cliente y 8 pedidos en distintos estados.
- **Tarjeta simulada:** `4242 4242 4242 4242` se aprueba y `4000 0000 0000 0002` se rechaza (cualquier número que pase Luhn se aprueba).

## Recorrido sugerido

1. Entra como `cliente@pizzeria.test`, arma un pedido y confírmalo: verás el seguimiento en vivo y el correo en Mailpit.
2. En otra ventana privada entra como `staff@pizzeria.test`: el pedido aparece en el tablero (con sonido y la campana). Acéptalo, prepáralo, márcalo listo y asígnale repartidor.
3. Entra como `courier@pizzeria.test` (mejor desde el celular o en vista móvil): "Salir a entregar" y "Marcar entregado".
4. Entra como `admin@pizzeria.test` y abre el **Panel** para ver las ventas.

Si nadie acepta un pedido en 10 minutos, el scheduler lo rechaza solo y avisa al cliente.

Al entregarse un pedido, la cola genera un **comprobante de venta en PDF** (sin validez tributaria) y se lo envía al cliente por correo; también se descarga desde el seguimiento del pedido y desde el historial del restaurante.

## Aislamiento entre restaurantes (dos barreras)

1. **Aplicación:** el middleware resuelve el restaurante (por subdominio en la web, por token en la API) y un *global scope* de Eloquent filtra todas las consultas por `tenant_id`.
2. **Base de datos (Row Level Security):** durante cada petición de un restaurante la conexión pasa al rol sin privilegios `delivery_tenant` y fija `app.current_tenant`; las políticas `tenant_isolation` de PostgreSQL (una por tabla con `tenant_id`) no entregan ni aceptan filas de otro restaurante, aunque una consulta se salte el filtro de Eloquent. La consola, las migraciones, los seeders y la cola usan el usuario normal. Se puede apagar con `DELIVERY_RLS=false`.

## API REST

API JSON sin estado con tokens de **Laravel Sanctum** (prefijo `/api`, dominio central `http://localhost:8002`). No usa subdominio: el restaurante se toma del token del usuario. Usa la misma lógica que la web (`PlaceOrder`, `TransitionOrder`, policies), así que valida precios, stock, horario, zonas y permisos igual.

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `/api` | Índice público: lista de endpoints y cómo autenticarse (se puede abrir en el navegador) |
| POST | `/api/login` | `{restaurant, email, password}` → `{token, token_type: "Bearer", user}` (6 intentos/min) |
| POST | `/api/logout` | Revoca el token actual |
| GET | `/api/me` | Usuario y restaurante del token |
| GET | `/api/productos` | Catálogo que se puede pedir, con modificadores y stock |
| GET | `/api/pedidos` | Cliente: los suyos · repartidor: asignados · admin/staff: todos. Filtro `?status=` |
| POST | `/api/pedidos` | Crea el pedido → **201** + `Location`. Cabecera opcional `Idempotency-Key` |
| GET | `/api/pedidos/{id}` | Detalle (de otro cliente → 403, de otro restaurante → 404) |
| PUT | `/api/pedidos/{id}/estado` | `{status, reason?, prep_minutes?, courier_id?}` según la máquina de estados |
| GET | `/api/pedidos/{id}/comprobante` | PDF del comprobante (solo pedidos entregados) |

Errores: 401 sin token, 403 sin permiso, 404 fuera de su restaurante, 422 con el detalle de validación o de la regla de negocio (`errors.order`). Ejemplos listos para usar en [`docs/api.http`](docs/api.http) (extensión REST Client de VS Code o Postman).

### Documentación interactiva (Swagger / OpenAPI)

**http://localhost:8002/docs/api** — generada automáticamente por [Scramble](https://scramble.dedoc.co) a partir del código (rutas, Form Requests y API Resources), así que siempre coincide con la API real. Muestra cada endpoint con sus campos, ejemplos y respuestas, y permite probarlo desde el navegador:

1. Abre **Autenticación → Iniciar sesión** y pulsa **Send API Request** (ya trae `cliente@pizzeria.test`).
2. Copia el `token` de la respuesta.
3. En cualquier otro endpoint pégalo en **Auth → Token** (queda guardado) y envía.

El documento OpenAPI en JSON está en `/docs/api.json` (se importa en Postman o Insomnia), o se exporta con `php artisan scramble:export`. Solo está disponible en desarrollo (`APP_ENV=local`): en producción responde 403.

## Comandos útiles

```bash
docker compose ps                                   # estado de los servicios
docker compose logs -f app                          # logs en vivo
docker compose logs --tail=20 queue scheduler       # jobs procesados y tareas programadas
docker compose exec -T app php artisan <comando>    # artisan
docker compose exec -T app php artisan test         # tests (BD delivery_test, no toca la de desarrollo)
docker compose exec -T app ./vendor/bin/pint        # formato PSR-12
docker compose exec -T app php artisan orders:auto-reject   # rechazo automático a mano
docker compose exec -T app php artisan queue:failed         # jobs fallidos (queue:retry all para reintentar)
docker compose exec -T vite npm <comando>           # npm
docker compose exec -T db psql -U delivery -d delivery_demo
docker compose down                                 # detener (conserva datos)
docker compose down -v                              # reset total (borra la BD)
```

## Tests

271 tests de Feature sobre PostgreSQL (`delivery_test`), organizados por área en `src/tests/Feature`: `Tenancy`, `Auth`, `Domain`, `Admin`, `Checkout`, `Orders`, `Customer`, `Api`. Cubren las historias de usuario (HU-01…HU-10), la máquina de estados del pedido, los permisos por rol y el aislamiento entre restaurantes.

## Troubleshooting

| Problema | Solución |
|---|---|
| `the input device is not a TTY` | Agregar `-T` a `docker compose exec/run` |
| `Failed opening vendor/autoload.php` | `docker compose run --rm -T app composer install` |
| VS Code: `Undefined type 'Illuminate\...'` | `docker compose cp app:/var/www/html/vendor/. src/vendor` y recargar la ventana |
| Página sin estilos | Verificar que `vite` esté corriendo (`docker compose logs vite`) y hacer Ctrl+F5 |
| Una clase nueva de Tailwind no se aplica | `docker compose restart vite` y recargar (caché del CSS con polling en Windows) |
| Cambios en `.env` no se aplican | `docker compose restart app queue scheduler` |
| Cambié un listener o notificación y sigue igual | `docker compose restart queue` (el worker guarda el código en memoria) |
| No llegan correos | Revisar `docker compose logs queue` y http://localhost:8026 |
| Imágenes de productos no se ven | `docker compose exec -T app php artisan storage:link` |
| Vista que no se actualiza | `docker compose exec -T app php artisan view:clear` |
| Puerto ocupado | Cambiar el puerto del host en `docker-compose.yml` (para Vite, también en `src/vite.config.js`) |
| Errores de *lock* de git en OneDrive | Mover el proyecto fuera de OneDrive (p. ej. `C:\dev\`) |
