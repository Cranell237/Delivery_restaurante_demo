# Delivery_restaurante_demo

Plataforma SaaS de **pedidos en línea para restaurantes** (entrega a domicilio y retiro en local). Cada restaurante tiene su propia tienda en un subdominio, con su menú, su personal y sus pedidos aislados del resto. Proyecto académico construido con **Laravel 13 + PostgreSQL 16 + Livewire 4 + Tailwind CSS v4**, todo dockerizado.

- Requerimientos: [`docs/`](docs/) (visión, infraestructura, funcionales, reglas de negocio, no funcionales, modelo de datos, historias de usuario)
- Avance por fase: [`requerimientos.md`](requerimientos.md)

## Funcionalidades

| Rol | Qué puede hacer |
|---|---|
| **Visitante** (dominio central) | Registrar un restaurante nuevo, que queda en `{nombre}.localhost:8080` |
| **Cliente** | Ver el menú (abierto/cerrado según horario), armar el carrito con extras y notas, pagar en efectivo (con vuelto) o con tarjeta simulada, seguir el pedido en vivo, ver "Mis pedidos", cancelar mientras está pendiente, guardar direcciones |
| **Operador** (staff) | Tablero de pedidos en tiempo real (aceptar con minutos de preparación, rechazar con motivo, avanzar estados, asignar repartidor), historial con filtros, campana de pedidos nuevos, pausar la tienda |
| **Repartidor** | "Mis entregas" en el celular: dirección, llamar, abrir en mapa, cuánto cobrar, salir a entregar, entregado / no se pudo entregar |
| **Administrador** | Todo lo del operador + dashboard (ventas, ticket promedio, top de productos, ventas por día), menú con categorías, productos, fotos, modificadores y **stock** (se descuenta con cada pedido y vuelve si se rechaza o cancela), horarios, zonas de reparto, pagos aceptados y usuarios del personal |
| **Sistema** | Correos al cliente en cada etapa (por cola), aviso al personal de cada pedido nuevo, rechazo automático de pedidos que nadie acepta en 10 minutos (scheduler) |

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (FrankenPHP en producción) |
| Base de datos | PostgreSQL 16 |
| Autenticación | Laravel Breeze (Blade + Alpine.js) |
| Reactividad | Livewire 4 (`wire:poll` para el tiempo real) |
| CSS / íconos | Tailwind CSS v4 (`@tailwindcss/vite`) / Material Symbols |
| Frontend build | Vite 8 + Node 22 |
| Colas, caché y sesiones | Redis 7 en producción (base de datos en desarrollo) |
| Tareas programadas | `schedule:work` |
| Correo (dev) | Mailpit |

## Despliegue en una máquina limpia

Único requisito: **Docker Desktop** (o Docker Engine + Compose v2) en ejecución y el puerto **8080** libre. No hace falta PHP, Composer, Node ni PostgreSQL.

```bash
git clone https://github.com/Cranell237/Delivery_restaurante_demo.git
cd Delivery_restaurante_demo
cp .env.example .env
docker compose up -d --build
```

(En PowerShell también funciona `cp`; en CMD usa `copy .env.example .env`.)

La primera vez tarda unos minutos en construir. El servicio `migrate` genera `APP_KEY`, crea las tablas, carga los datos demo y termina; recién entonces arrancan la API, el worker y el scheduler. Comprueba con `docker compose ps` que `app`, `db` y `redis` estén `healthy` y abre:

| Qué | URL |
|---|---|
| Portal central | http://localhost:8080 |
| Tienda demo | http://pizzeria.localhost:8080 · http://sushi.localhost:8080 |
| API REST | http://localhost:8080/api |
| Swagger | http://localhost:8080/docs/api |
| Salud | http://localhost:8080/up |

Si el 8080 está ocupado, cambia `APP_PORT` **y** `APP_URL` en `.env` y repite `docker compose up -d`. Las claves de `.env.example` son marcadores de posición: cámbialas antes del primer arranque en un equipo compartido (PostgreSQL guarda la clave al crear el volumen; para cambiarla después hay que recrearlo con `docker compose down -v`, que **borra los datos**).

### Arquitectura de red y puertos

```mermaid
flowchart LR
    U["Navegador / Postman"] -->|"localhost:8080 (único puerto publicado)"| APP

    subgraph docker["Docker · proyecto delivery-prod"]
        subgraph front["red frontend (bridge)"]
            APP["app · API + web<br/>FrankenPHP :8080<br/>uid 10001"]
        end
        subgraph back["red backend (bridge, internal: sin salida ni entrada externa)"]
            MIG["migrate<br/>(corre una vez)"]
            WRK["worker<br/>queue:work<br/>uid 10001"]
            SCH["scheduler<br/>schedule:work<br/>uid 10001"]
            DB[("db · PostgreSQL 16<br/>:5432 solo interno")]
            RED[("redis · Redis 7<br/>:6379 solo interno")]
            MAIL["mailpit · SMTP<br/>:1025 solo interno"]
        end
    end

    APP --> DB
    APP -->|"caché, sesiones, encola"| RED
    WRK -->|"toma trabajos"| RED
    WRK --> DB
    WRK -->|"correos"| MAIL
    SCH --> DB
    SCH --> RED
    MIG --> DB
    DB --- V1[("volumen pgdata")]
    RED --- V2[("volumen redisdata")]
    APP --- V3[("volumen uploads")]
    WRK --- V3
```

`app` está en las dos redes; los demás servicios, solo en `backend`, y se encuentran por su nombre (`db`, `redis`, `mailpit`).

### Controles de seguridad

| Control | Cómo |
|---|---|
| Imagen multi-etapa | `Dockerfile`: `builder` (Composer `--no-dev`, extensiones) → `assets` (Node) → `runtime` (Alpine sin compiladores, Composer, git ni Node) |
| Sin root | API, worker y scheduler corren como `appuser` (10001); PostgreSQL, Redis y Mailpit, con su propio usuario |
| Permisos mínimos | `read_only`, `cap_drop: ALL`, `no-new-privileges`; solo se escribe en `storage/` y `bootstrap/cache/` |
| Secretos | En `.env` (ignorado por Git) vía `env_file`; la app no recibe la clave del superusuario de PostgreSQL |
| Base de datos | La app entra con `delivery_app`, que no es superusuario, y cada petición baja al rol `delivery_tenant` con Row Level Security |
| Redis | Con contraseña, AOF activado y sin puerto en el host |
| Arranque y resiliencia | `healthcheck` en `db`, `redis` y `app`; `depends_on: service_healthy`; `restart: unless-stopped`; límites de memoria y procesos |

### Verificar el despliegue

En Windows, este script recorre la lista de cotejo completa (usuario, puertos, healthchecks, flujo E2E, cola, caída simulada y persistencia). Crea un pedido de prueba y reinicia los contenedores sin borrar datos:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\verificar.ps1
```

A mano, en cualquier sistema:

```bash
docker compose ps                                   # healthy y sin puertos en db/redis
docker compose exec app whoami                      # appuser
docker compose exec worker id                       # uid=10001(appuser)
docker compose exec app getent hosts db redis       # DNS interno
docker compose logs -f worker                       # trabajos en cola
docker compose exec app php artisan migrate:status  # migraciones
docker compose stats                                # consumo
docker compose exec app pkill -9 -f frankenphp      # caída simulada: Docker lo reinicia solo
docker compose down && docker compose up -d         # los datos siguen ahí
```

`docker kill` o `docker stop` no sirven para probar el reinicio: Docker los toma como una parada pedida por ti y respeta `unless-stopped`.

Los correos se ven sin abrir puertos: `docker compose exec mailpit wget -qO- http://127.0.0.1:8025/api/v1/messages`.

### Latencia y caché en Redis

El menú (tienda web y `GET /api/productos`) se guarda en Redis 60 segundos por restaurante y se invalida al instante si cambia un producto, una categoría, una opción o el stock (`App\Menu\MenuCache`). Los pedidos siempre validan precios y stock contra PostgreSQL.

ApacheBench, 1000 peticiones con 10 simultáneas por caso, promedio de 2 rondas, 0 errores, todo en un mismo equipo:

| Ruta | Métrica | Sin caché | Con Redis | Cambio |
|---|---|---|---|---|
| Menú web `/` | mediana (p50) | 88 ms | 80 ms | −10 % |
| | p95 | 116 ms | 109 ms | −6 % |
| | peticiones/s | 110 | 122 | +11 % |
| `GET /api/productos` | mediana (p50) | 67 ms | 59 ms | −13 % |
| | p95 | 84 ms | 81 ms | −4 % |
| | peticiones/s | 146 | 164 | +13 % |

La mejora es moderada porque el menú demo es pequeño: la caché elimina sus 4 consultas SQL, pero la mayor parte del tiempo es arrancar Laravel y dibujar la página. Como referencia, el entorno de desarrollo (`artisan serve` con bind mount, 200 peticiones) tarda 702 ms y 332 ms de mediana en esas mismas rutas.

Para repetirlo, cambia `DELIVERY_MENU_CACHE_SECONDS` (0 = sin caché) en `.env`, ejecuta `docker compose up -d app` y lanza:

```bash
docker run --rm --network delivery-prod_frontend httpd:2.4-alpine ab -q -n 1000 -c 10 -H "Host: pizzeria.localhost" http://app:8080/
```


## Desarrollo local (recarga en caliente)

Usa otro archivo, `compose.dev.yaml`, con el código montado desde tu carpeta. Puede convivir con el despliegue endurecido: tiene sus propios volúmenes y puertos (publicados solo en `127.0.0.1`).

| Servicio | Puerto | URL / acceso |
|---|---|---|
| `app` (Laravel) | **8002** | http://localhost:8002 y http://{slug}.localhost:8002 |
| `vite` | **5175** | Servidor de CSS/JS, lo usa la app |
| `db` (PostgreSQL) | **5435** | `localhost:5435`, credenciales de `src/.env` (tests: base `delivery_test`) |
| `mailpit` | **8026** / **1026** | http://localhost:8026 — bandeja con todos los correos |

```bash
cp src/.env.example src/.env
docker compose -f compose.dev.yaml build
docker compose -f compose.dev.yaml run --rm -T app composer install
docker compose -f compose.dev.yaml run --rm -T app php artisan key:generate
docker compose -f compose.dev.yaml up -d
docker compose -f compose.dev.yaml exec -T app php artisan migrate --seed
docker compose -f compose.dev.yaml exec -T app php artisan storage:link
```

Los datos demo incluyen imágenes (créditos en `src/database/seeders/images/{slug}/CREDITOS.md`). Para que el editor reconozca las clases de Laravel: `docker compose -f compose.dev.yaml cp app:/var/www/html/vendor/. src/vendor`.

## Restaurantes y usuarios demo

Cada restaurante vive en su subdominio: `http://{slug}.localhost:8080` (los navegadores resuelven `*.localhost` sin tocar el archivo hosts). Todos los usuarios demo tienen la contraseña **`password`**.

| Restaurante | URL | Usuarios |
|---|---|---|
| Pizzería Don Mario | http://pizzeria.localhost:8080 | `admin@pizzeria.test`, `staff@pizzeria.test`, `courier@pizzeria.test`, `cliente@pizzeria.test` |
| Sushi Nikko | http://sushi.localhost:8080 | `admin@sushi.test`, `staff@sushi.test`, `courier@sushi.test`, `cliente@sushi.test` |

- El email es único **por restaurante**: un usuario de `sushi` no puede entrar en `pizzeria`.
- Después del login: admin/operador → tablero de pedidos; repartidor → mis entregas; cliente → menú.
- Cada restaurante trae menú con modificadores, zonas de reparto, una dirección para el cliente y 8 pedidos en distintos estados.
- **Tarjeta simulada:** `4242 4242 4242 4242` se aprueba y `4000 0000 0000 0002` se rechaza (cualquier número que pase Luhn se aprueba).

## Recorrido sugerido

1. Entra como `cliente@pizzeria.test`, arma un pedido y confírmalo: verás el seguimiento en vivo y el correo (ver Mailpit en [Verificar el despliegue](#verificar-el-despliegue)).
2. En otra ventana privada entra como `staff@pizzeria.test`: el pedido aparece en el tablero (con sonido y la campana). Acéptalo, prepáralo, márcalo listo y asígnale repartidor.
3. Entra como `courier@pizzeria.test` (mejor desde el celular o en vista móvil): "Salir a entregar" y "Marcar entregado".
4. Entra como `admin@pizzeria.test` y abre el **Panel** para ver las ventas.

Si nadie acepta un pedido en 10 minutos, el scheduler lo rechaza solo y avisa al cliente.

Al entregarse un pedido, la cola genera un **comprobante de venta en PDF** (sin validez tributaria) y se lo envía al cliente por correo; también se descarga desde el seguimiento del pedido y desde el historial del restaurante.

## Aislamiento entre restaurantes (dos barreras)

1. **Aplicación:** el middleware resuelve el restaurante (por subdominio en la web, por token en la API) y un *global scope* de Eloquent filtra todas las consultas por `tenant_id`.
2. **Base de datos (Row Level Security):** durante cada petición de un restaurante la conexión pasa al rol sin privilegios `delivery_tenant` y fija `app.current_tenant`; las políticas `tenant_isolation` de PostgreSQL (una por tabla con `tenant_id`) no entregan ni aceptan filas de otro restaurante, aunque una consulta se salte el filtro de Eloquent. La consola, las migraciones, los seeders y la cola usan el usuario normal. Se puede apagar con `DELIVERY_RLS=false`.

## API REST

API JSON sin estado con tokens de **Laravel Sanctum** (prefijo `/api`, dominio central `http://localhost:8080`). No usa subdominio: el restaurante se toma del token del usuario. Usa la misma lógica que la web (`PlaceOrder`, `TransitionOrder`, policies), así que valida precios, stock, horario, zonas y permisos igual.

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

### Documentación interactiva (Swagger UI)

**http://localhost:8080/docs/api** — [Swagger UI](https://swagger.io/tools/swagger-ui/) con un documento OpenAPI que [Scramble](https://scramble.dedoc.co) genera a partir del código (rutas, Form Requests y API Resources), así que siempre coincide con la API real. Muestra cada endpoint con sus campos, ejemplos y respuestas, y permite probarlo desde el navegador:

1. Abre `POST /login`, pulsa **Try it out** y luego **Execute** (ya trae `cliente@pizzeria.test`).
2. Copia el `token` de la respuesta.
3. Pulsa **Authorize**, pega el token y confirma: queda guardado para todos los endpoints.

La pantalla se carga desde un CDN (versión fija, con verificación de integridad), así que necesita internet.

El documento OpenAPI en JSON está en `/docs/api.json` (se importa en Postman o Insomnia), o se exporta con `php artisan scramble:export`. En desarrollo siempre está disponible; en producción responde 403 salvo `DELIVERY_API_DOCS=true` (así viene en `.env.example`, para poder evaluarlo).

## Comandos útiles

```bash
docker compose -f compose.dev.yaml ps                                   # estado de los servicios
docker compose -f compose.dev.yaml logs -f app                          # logs en vivo
docker compose -f compose.dev.yaml logs --tail=20 queue scheduler       # jobs procesados y tareas programadas
docker compose -f compose.dev.yaml exec -T app php artisan <comando>    # artisan
docker compose -f compose.dev.yaml exec -T app php artisan test         # tests (BD delivery_test, no toca la de desarrollo)
docker compose -f compose.dev.yaml exec -T app ./vendor/bin/pint        # formato PSR-12
docker compose -f compose.dev.yaml exec -T app php artisan orders:auto-reject   # rechazo automático a mano
docker compose -f compose.dev.yaml exec -T app php artisan queue:failed         # jobs fallidos (queue:retry all para reintentar)
docker compose -f compose.dev.yaml exec -T vite npm <comando>           # npm
docker compose -f compose.dev.yaml exec -T db psql -U delivery -d delivery_demo
docker compose -f compose.dev.yaml down                                 # detener (conserva datos)
docker compose -f compose.dev.yaml down -v                              # reset total (borra la BD)
```

## Tests

281 tests de Feature sobre PostgreSQL (`delivery_test`), organizados por área en `src/tests/Feature`: `Tenancy`, `Auth`, `Domain`, `Admin`, `Checkout`, `Orders`, `Customer`, `Api`, `Menu`. Cubren las historias de usuario (HU-01…HU-10), la máquina de estados del pedido, los permisos por rol y el aislamiento entre restaurantes.

## Troubleshooting

| Problema | Solución |
|---|---|
| `the input device is not a TTY` | Agregar `-T` a `docker compose -f compose.dev.yaml exec/run` |
| `Failed opening vendor/autoload.php` | `docker compose -f compose.dev.yaml run --rm -T app composer install` |
| VS Code: `Undefined type 'Illuminate\...'` | `docker compose -f compose.dev.yaml cp app:/var/www/html/vendor/. src/vendor` y recargar la ventana |
| Página sin estilos | Verificar que `vite` esté corriendo (`docker compose -f compose.dev.yaml logs vite`) y hacer Ctrl+F5 |
| Una clase nueva de Tailwind no se aplica | `docker compose -f compose.dev.yaml restart vite` y recargar (caché del CSS con polling en Windows) |
| Cambios en `.env` no se aplican | `docker compose -f compose.dev.yaml restart app queue scheduler` |
| Cambié un listener o notificación y sigue igual | `docker compose -f compose.dev.yaml restart queue` (el worker guarda el código en memoria) |
| No llegan correos | Revisar `docker compose -f compose.dev.yaml logs queue` y http://localhost:8026 |
| Imágenes de productos no se ven | `docker compose -f compose.dev.yaml exec -T app php artisan storage:link` |
| Vista que no se actualiza | `docker compose -f compose.dev.yaml exec -T app php artisan view:clear` |
| Puerto ocupado | Cambiar el puerto del host en `compose.dev.yaml` (para Vite, también en `src/vite.config.js`) |
| Errores de *lock* de git en OneDrive | Mover el proyecto fuera de OneDrive (p. ej. `C:\dev\`) |
