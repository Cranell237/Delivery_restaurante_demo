# Checklist de requerimientos — Delivery_restaurante_demo

> Esta lista es la fuente de verdad del avance. Marca `[x]` cada ítem al completarlo.
> Sigue las fases **en orden**. Todos los comandos se ejecutan dentro de Docker.
> El detalle de cada requerimiento está en [`docs/`](docs/):
> - [visión](docs/00-vision-y-alcance.md)
> - [infraestructura](docs/01-infraestructura.md)
> - [funcionales](docs/02-requerimientos-funcionales.md)
> - [reglas](docs/03-reglas-de-negocio.md)
> - [no funcionales](docs/04-requerimientos-no-funcionales.md)
> - [datos](docs/05-modelo-de-datos.md)
> - [historias](docs/06-historias-de-usuario.md)

## 0. Decisiones previas (validar con el ingeniero)
- [ ] SUP-01 Multi-tenant por subdominio (sí/no)
- [ ] SUP-02 Email de cliente único por tenant
- [ ] SUP-04 Pago con tarjeta simulado
- [ ] SUP-05 Tiempo real con `wire:poll`

## 1. Infraestructura Docker
- [x] `git init` + `.gitignore` (DOC-04) — un commit por fase en `main`, publicado en GitHub
- [x] `docker-compose.yml` con `app`, `vite`, `db`, `queue`, `scheduler`, `mailpit` (puertos 8002 / 5175 / 5435 / 8026)
- [x] `docker/app/Dockerfile` PHP 8.4 + `pdo_pgsql`, `intl`, `zip`, `bcmath`, `opcache`, `pcntl` (sin Node)
- [x] Healthcheck en `db` y `depends_on: service_healthy`
- [x] Volúmenes `pgdata`, `vendor`, `node_modules`
- [x] `.dockerignore`
- [x] Imagen construida (`docker compose build`)

## 2. Scaffolding Laravel 13
- [x] Proyecto creado en `./src` (Laravel 13.45)
- [x] `.env` y `.env.example` configurados para pgsql/Docker, `APP_LOCALE=es`, `CENTRAL_DOMAIN`, Mailpit
- [x] `config/delivery.php` con valores del negocio + `config('app.central_domain')`
- [x] `laravel-lang/common` (español): `lang/es.json` + `lang/es/*.php`, login y validación verificados en español

## 3. Auth + frontend
- [x] Breeze (Blade) instalado — 25 tests pasan
- [x] Tailwind v4 con `@tailwindcss/vite` (sin config v3)
- [x] `vite.config.js` con puerto 5175, `origin`, `cors`, polling
- [x] Livewire 4 instalado (Alpine cargado desde el ESM de Livewire, `inject_assets=false`, componentes tipo `class`)
- [x] Base visual de Google Stitch: tema en `app.css` (`@theme`), íconos `material-symbols`, componentes (`x-icon`, `x-alert`, `x-badge`, `x-card`, `x-checkbox`, botones e inputs) y pantallas de auth rediseñadas

## 4. Multitenancy
- [x] Migraciones de `tenants` y campos de tenant en `users` (`unique(tenant_id, email)`)
- [x] `TenantManager`, `ResolveTenant` (comparando contra `CENTRAL_DOMAIN`) y trait `BelongsToTenant` — `ResolveTenant` corre antes de `auth` y del route model binding; 404 si el subdominio no existe, 503 "restaurante no disponible" si está inactivo, RF-TEN-06 y RN-62
- [x] Registro de restaurante en el dominio central (HU-01): landing de Stitch 01 + `/register`, acción `RegisterRestaurant` en transacción, slug único con sufijo `-1`, `-2`… y subdominios reservados
- [x] Registro de clientes (con teléfono) y login filtrado por tenant; `/login` central pide el subdominio del restaurante
- [x] Enum `UserRole`, `TenantPolicy`, `UserPolicy` (incluye RN-61), middleware `role:` y redirección por rol (RF-AUT-07)
- [x] Test de aislamiento de tenants (HU-10) — `/orders/{id}` de otro restaurante da 404 (Fase 7) y el tablero no abre pedidos ajenos (Fase 8)
- [x] Tests sobre PostgreSQL `delivery_test` (RNF-QA-04), forzado en `phpunit.xml`; seeders `TenantSeeder` y `UserSeeder` idempotentes — 67 tests en verde

## 5. Modelo de dominio
- [x] Migraciones según [05-modelo-de-datos](docs/05-modelo-de-datos.md), en orden (13 tablas, `100002`…`100014`), con CHECK de PostgreSQL para RN-72, RN-73, montos ≥ 0, cantidad > 0 y horario válido
- [x] Enums `OrderType`, `OrderStatus` (grafo de transiciones, `isFinal`, `color`, `timestampColumn`), `PaymentMethod`, `PaymentStatus`
- [x] Modelos con `#[Fillable]`, casts y relaciones; todos con `BelongsToTenant`; `Product` con SoftDeletes; `Order.status` fuera de Fillable (RN-16)
- [x] Factories para todos los modelos (trait `InheritsTenant`: el hijo siempre queda en el tenant del padre)
- [x] Seeders idempotentes (tenants + horarios, usuarios, zonas, menú con modificadores, direcciones y pedidos) — `OrderSeeder` (Fase 8) completa hasta 8 pedidos por restaurante usando `PlaceOrder`, `AssignCourier` y `TransitionOrder`
- [x] `migrate:fresh --seed` funciona; un segundo `db:seed` no duplica datos (verificado a mano y con `DemoSeederTest`) — 106 tests en verde

## 6. Configuración y menú (panel admin)
- [x] Datos del restaurante + logo (RF-CFG-01)
- [x] Extra: portada del menú (`tenants.cover_path`), imágenes demo en `database/seeders/images` (`DemoImagesSeeder`) y foto de fondo en las pantallas de acceso
- [x] Horarios (RF-CFG-02) y pausa (RF-CFG-03)
- [x] Zonas de reparto (RF-CFG-04)
- [x] CRUD de categorías y productos con Form Requests (RF-MEN-01, 02, 06)
- [x] Modificadores (RF-MEN-05)
- [x] Gestión de usuarios del personal (RF-AUT-05)
- [x] Tests de la Fase 6: configuración, horarios, pausa, zonas, menú, modificadores y personal (31 tests, `tests/Feature/Admin`)

## 7. Catálogo, carrito y checkout
- [x] Menú público con estado abierto/cerrado (RF-CAT-01, 05)
- [x] Carrito Livewire en sesión (RF-CAT-02…04)
- [x] Direcciones del cliente (RF-CLI-04)
- [x] Acciones `CalculateOrderTotals` + `PlaceOrder` (transacción, RN-01…RN-09, RN-20…RN-28, RN-50…RN-52)
- [x] Pago en efectivo y tarjeta simulada (RN-30…RN-32; RN-33 reembolso al rechazar/cancelar, hecho en la Fase 8)
- [x] Pantalla de confirmación (RF-CHK-08)
- [x] Tests de checkout (HU-04): 34 tests en `tests/Feature/Checkout` — el correo de confirmación de HU-04 queda para la Fase 10 (eventos y colas)

## 8. Gestión de pedidos y reparto
- [x] `OrderStatus::canTransitionTo()` + acción `TransitionOrder` con `lockForUpdate` e historial (RN-10…RN-16) — también RN-30 (efectivo pagado al entregar), RN-33 (reembolso de tarjeta), RN-40/41 (hora estimada); el evento de RN-14 queda para la Fase 10
- [x] Tablero Livewire con `wire:poll` (RF-PED-01…07) — Stitch 10/11: columnas por estado, aviso de pedido nuevo, modales aceptar (minutos) / rechazar (motivo), panel de detalle con historial
- [x] Historial y filtros de pedidos (RF-PED-09) — fecha, estado, tipo y código, paginado; abre el pedido en el panel del tablero
- [x] Asignación de repartidor y vista "Mis entregas" (RF-REP-01…06) — `AssignCourier` (se permite desde Aceptado hasta Listo); Stitch 12 móvil con cobro en efectivo, "Salir a entregar", "Marcar entregado" y "No se pudo entregar" con motivo
- [x] Tests de la máquina de estados y de las Policies (HU-05, HU-06): `tests/Feature/Orders` (27 tests) — 199 tests en verde

## 9. Área del cliente
- [x] Seguimiento con línea de tiempo (RF-CLI-01) — Stitch 07, componente Livewire `OrderTracking` con `wire:poll` cada 10 s mientras el pedido no termina; muestra la hora estimada y el motivo si se rechazó/canceló/falló
- [x] Mis pedidos y cancelación en `pendiente` (RF-CLI-02, 03) — Stitch 08 (activos primero, paginado); cancelar con confirmación vía `TransitionOrder` (RN-12; tarjeta → reembolso RN-33). HU-07: 7 tests en `tests/Feature/Customer` — 206 tests en verde

## 10. Eventos, colas y scheduler
- [x] Eventos `OrderPlaced` y `OrderStatusChanged` con sus listeners (RF-NOT-03, RN-14) — los disparan `PlaceOrder` y `TransitionOrder` con `ShouldDispatchAfterCommit`; listeners en cola con 3 reintentos (fallidos a `failed_jobs`, RF-AUTO-03)
- [x] Correos en cola, visibles en Mailpit (RF-NOT-01) — confirmación con detalle y enlace de seguimiento; avisos de aceptado, rechazado, listo para retirar, en camino, entregado, fallido y cancelado por el restaurante
- [x] Notificaciones en la app para el personal (RF-NOT-02) — canal `database` a admin/staff activos + campana con no leídas en el panel (RF-NOT-04)
- [x] Rechazo automático en el scheduler + test (RF-AUTO-01, HU-08) — comando `orders:auto-reject` cada minuto con `withoutOverlapping`, motivo "No aceptado a tiempo", historial con `user_id = null` y correo al cliente — 217 tests en verde

## 11. Dashboard
- [x] Métricas del día (RF-DSH-01) — Stitch 09 en `/admin/dashboard` (solo admin), rangos hoy / 7 / 30 días: pedidos, ventas (sin rechazados, cancelados ni fallidos), ticket promedio, pendientes ahora y pedidos por estado (HU-09)
- [x] Top de productos y ventas por día (RF-DSH-02, 03) — top 5 por unidades e ingresos; barras de ventas de 7 o 30 días con los días sin ventas en 0; también tiempos promedio de preparación y entrega (RF-DSH-04). 8 tests en `tests/Feature/Admin/DashboardTest.php` — 225 tests en verde

## 12. Verificación final y documentación
- [x] `php artisan test` en verde — 225 tests (666 aserciones)
- [x] `pint` sin cambios pendientes — `pint --test` en verde
- [x] Flujo completo probado en el navegador: registro del restaurante → menú → pedido del cliente → tablero → reparto → entregado — restaurante nuevo "Café Recorrido": horario, zona, categoría, producto y repartidor creados por su admin; cliente registrado; pedido `CAF-000001` en efectivo aceptado, preparado, asignado, despachado y entregado por el repartidor (móvil); efectivo marcado pagado, historial completo y 4 correos en Mailpit
- [x] Persistencia tras `docker compose down && up -d` — mismos tenants, usuarios y pedidos antes y después
- [x] README completo (DOC-01, DOC-02), con credenciales demo — funcionalidades por rol, puertos en una sola tabla, instalación con `migrate --seed`, recorrido sugerido, comandos, tests y troubleshooting

## 13. Caso práctico U3 T4 (backend Laravel + PostgreSQL)
Contraste con el PDF "U3 T4 Caso Práctico: Desarrollo integral del backend para procesar flujos de trabajo específicos". Ya se cumplía: multitenant, modelo normalizado con FK y CHECK, migraciones con rollback, Eloquent, middlewares, transacciones con `lockForUpdate`, idempotencia, máquina de estados, inyección de dependencias, colas y tests. Lo que faltaba o estaba a medias:
- [x] **A. Inventario con stock** (validación de inventario físico) — `products.stock` (null = sin control, CHECK ≥ 0); `CalculateOrderTotals` suma lo pedido por producto y avisa "Solo quedan N"; `PlaceOrder` descuenta con `UPDATE … WHERE stock >= q` dentro de la transacción (si falla, rollback de todo); `TransitionOrder` devuelve las unidades al rechazar o cancelar (no al fallar la entrega); campo "Stock" en el formulario del producto, insignias en el menú del admin, "Agotado" / "¡Últimas N!" en la tienda y el modal no deja pasar del stock. 13 tests en `tests/Feature/Checkout/StockTest.php` — 240 tests en verde
- [x] **B. API REST con Sanctum** — sin estado, tokens Bearer (`php artisan install:api`); el tenant sale del token con el middleware `ResolveApiTenant` (antes del route model binding); `/api/login` (restaurante + email + contraseña, 6/min), `/api/logout`, `/api/me`, `/api/productos`, `/api/pedidos` (GET filtrado por rol, POST → 201 + `Location` + `Idempotency-Key`), `/api/pedidos/{id}`, `PUT /api/pedidos/{id}/estado` (vía `TransitionOrder`, `courier_id` opcional); API Resources, Form Requests y 401/403/404/422 en JSON; ejemplos en `docs/api.http` y sección en el README. 14 tests en `tests/Feature/Api/OrderApiTest.php` — 254 tests en verde
- [x] **C. Comprobante de venta en PDF generado en cola** (sin validez tributaria) — `barryvdh/laravel-dompdf`; al pasar a Entregado, el listener en cola `GenerateReceiptOnDelivery` ejecuta `GenerateOrderReceipt` (vista `pdf/receipt`, A5, fuente con subsetting ~25 KB, idempotente), guarda el archivo en el disco privado (`orders.receipt_path`) y envía el correo "Comprobante de tu pedido" con el PDF adjunto; descarga protegida por `OrderPolicy::view` en `/orders/{id}/receipt` (botón en el seguimiento e ícono en el historial) y `GET /api/pedidos/{id}/comprobante` (`receipt_url` en el JSON); si la cola aún no corrió, se genera al descargar. 8 tests en `tests/Feature/Orders/OrderReceiptTest.php` — 262 tests en verde
- [x] **D. Row Level Security en PostgreSQL** (defensa en profundidad) — migración `2026_12_09_100001`: rol `delivery_tenant` (NOLOGIN, sin superusuario ni BYPASSRLS, solo DML) y política `tenant_isolation` (`USING` + `WITH CHECK` sobre `tenant_id = app.current_tenant`) en las 13 tablas con `tenant_id`; `App\Tenancy\DatabaseTenantContext` hace `SET ROLE` + `set_config` durante la petición (en `ResolveTenant` y `ResolveApiTenant`) y lo quita al terminar, también si hay excepción; consola, seeders y cola sin cambios; `DELIVERY_RLS` en `config('delivery.rls')`. El usuario `delivery` de Docker es superusuario (ignora RLS), por eso el cambio de rol. 5 tests en `tests/Feature/Tenancy/RowLevelSecurityTest.php` (SQL crudo y `withoutGlobalScopes()` solo ven su tenant, INSERT ajeno rechazado, UPDATE/DELETE ajeno afecta 0 filas, web/API sí y central no) — 267 tests en verde
- [x] **Documentación de la API (Swagger/OpenAPI)** — `dedoc/scramble` genera el OpenAPI 3.1 desde el código; página interactiva con **Swagger UI** en `/docs/api` (botón Authorize con token Bearer) y JSON en `/docs/api.json`; endpoints agrupados (Índice, Autenticación, Catálogo, Pedidos) con títulos, descripciones y ejemplos en español; solo en desarrollo (gate `viewApiDocs`, 403 en producción). 3 tests en `tests/Feature/Api/ApiDocsTest.php` — 271 tests en verde

## 14. U4 T1 — Endurecimiento y orquestación con Docker Compose
- [x] **Fase 1. Auditoría, secretos, red y volúmenes** — `compose.yaml` (`services`, `networks`, `volumes`, `env_file`), `.env.example` documentado, credenciales fuera de Git, redes `frontend`/`backend` (interna), volúmenes `pgdata`, `redisdata`, `uploads`, `app_key`; desarrollo separado en `compose.dev.yaml`
- [x] **Fase 2. Multi-stage sin root** — `Dockerfile` (`builder` → `assets` → `runtime` Alpine + FrankenPHP), `appuser` 10001, `read_only`, `cap_drop: ALL`; imagen de 244 MB a 68 MB comprimida (590 → 218 MB en disco) frente a una etapa equivalente
- [x] **Fase 3. Puertos cerrados** — solo `app` publica (8080); PostgreSQL y Redis con `expose` en red interna
- [x] **Fase 4. Healthchecks, orden y reinicio** — `pg_isready`, `redis-cli ping`, `GET /up`; `service_healthy`; `restart: unless-stopped` probado con caída simulada
- [x] **App:** caché del menú en Redis (`App\Menu\MenuCache`, invalidación por cambios y stock), usuario de BD sin superusuario, `delivery:demo`, Swagger activable con `DELIVERY_API_DOCS`, caducidad de tokens con `SANCTUM_EXPIRATION`
- [x] `scripts/verificar.ps1` recorre la lista de cotejo; probado sobre un clon limpio en el equipo del autor — 281 tests en verde
- [ ] **Fase 5. Validación cruzada** — despliegue por el revisor en otra máquina y acta del compañero verificado
