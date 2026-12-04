# 05 · Modelo de datos, migraciones y seeders

> Una sola BD PostgreSQL. Todas las tablas de negocio llevan `tenant_id` (excepto `tenants`) y `timestamps()`.
> Convenciones del proyecto base: migraciones anónimas con `up()`/`down()`, una tabla por migración, prefijo de fecha en orden de dependencia, y `foreignId()->constrained()` con una política de borrado explícita.

---

## 1. Diagrama entidad-relación

```
tenants 1─┬─* users ─────────────┬─* addresses *─1 delivery_zones
          ├─* business_hours     │
          ├─* delivery_zones     ├─* orders (customer_id)
          ├─* categories 1─* products 1─* modifier_groups 1─* modifier_options
          └─* orders ────────────┘ (courier_id → users)
                 ├─1 payments
                 ├─* order_status_histories (user_id → users)
                 └─* order_items (product_id → products)
                        └─* order_item_options (modifier_option_id → modifier_options)
```

## 2. Tablas

### `tenants`
| Columna | Tipo | Notas |
|---|---|---|
| id | bigint PK | |
| name | string | |
| slug | string unique | subdominio |
| phone, address | string nullable | |
| description | text nullable | |
| logo_path | string nullable | |
| currency | string(3) default `USD` | |
| is_active | bool default true | activado por la plataforma |
| is_paused | bool default false | RF-CFG-03 |
| accepts_delivery / accepts_pickup | bool default true | RF-CFG-05 |
| accepts_cash / accepts_card | bool default true | RF-CFG-07 |
| prep_time_minutes | smallint default 20 | RN-40 |
| pickup_min_order | decimal(10,2) default 0 | RN-07 |
| order_sequence | integer default 0 | RN-51 |

### `users` (se modifica la tabla de Breeze)
| Columna | Tipo | Notas |
|---|---|---|
| tenant_id | FK tenants, cascade | **nullable solo durante el registro**; en la práctica siempre tiene valor |
| role | string | Enum `UserRole` |
| phone | string nullable | |
| is_active | bool default true | RN-62 |
| — | `unique(tenant_id, email)` | se quita el `unique(email)` de Breeze (RF-AUT-03) |

### `business_hours`
`tenant_id`, `day_of_week` (0–6), `opens_at` time, `closes_at` time. Varias filas por día = varios turnos. CHECK `closes_at > opens_at`.

### `delivery_zones`
`tenant_id`, `name`, `fee` decimal(10,2), `min_order` decimal(10,2), `eta_minutes` smallint, `is_active` bool.

### `addresses`
`tenant_id`, `user_id` (FK cascade), `delivery_zone_id` (FK restrict), `label` (Casa/Trabajo), `street`, `number`, `reference` nullable.

### `categories`
`tenant_id`, `name`, `position` int, `is_active` bool. `unique(tenant_id, name)`.

### `products`
`tenant_id`, `category_id` (FK restrict), `name`, `description` nullable, `price` decimal(10,2) CHECK > 0, `image_path` nullable, `is_available` bool, `position` int, `softDeletes()`.

### `modifier_groups` (Should)
`tenant_id`, `product_id` (FK cascade), `name`, `min_select` smallint, `max_select` smallint, `position`.

### `modifier_options` (Should)
`tenant_id`, `modifier_group_id` (FK cascade), `name`, `price` decimal(10,2) default 0, `is_available` bool.

### `orders`
| Columna | Tipo | Notas |
|---|---|---|
| tenant_id | FK cascade | |
| code | string | `unique(tenant_id, code)` |
| customer_id | FK users, restrict | |
| courier_id | FK users nullable, nullOnDelete | |
| type | string | Enum `OrderType`: `delivery`, `pickup` |
| status | string | Enum `OrderStatus`, índice `(tenant_id, status, created_at)` |
| delivery_zone_id | FK nullable, nullOnDelete | |
| delivery_address | text nullable | **snapshot** de la dirección |
| customer_name, customer_phone | string | snapshot |
| notes | text nullable | |
| subtotal, delivery_fee, discount, total | decimal(10,2) | CHECK ≥ 0 |
| prep_minutes | smallint | |
| estimated_at | timestamp nullable | RN-40 |
| accepted_at, ready_at, dispatched_at, delivered_at, cancelled_at | timestamp nullable | RN-13 |
| cancel_reason | string nullable | |

### `order_items`
`tenant_id`, `order_id` (FK cascade), `product_id` (FK restrict, nullable si se prefiere), `product_name` (snapshot), `unit_price` decimal (snapshot con opciones), `quantity` smallint CHECK > 0, `line_total` decimal, `notes` nullable.

### `order_item_options`
`tenant_id`, `order_item_id` (FK cascade), `modifier_option_id` (FK nullOnDelete), `name` (snapshot), `price` (snapshot).

### `payments`
`tenant_id`, `order_id` (FK cascade, unique), `method` (Enum `PaymentMethod`: `cash`, `card`), `status` (Enum `PaymentStatus`), `amount` decimal, `cash_tendered` decimal nullable, `card_last4` string(4) nullable, `reference` nullable, `paid_at` nullable.

### `order_status_histories`
`tenant_id`, `order_id` (FK cascade), `user_id` (FK nullable, nullOnDelete; null = sistema), `from_status` nullable, `to_status`, `note` nullable, `created_at`.

### Tablas de Laravel
`sessions`, `cache`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `notifications` (`php artisan make:notifications-table`).

### Opcionales (Could)
`reviews` (`order_id` unique, `rating` 1–5, `comment`), `coupons`.

## 3. Orden de migraciones

```
0001_01_01_000000_create_users_table            (Breeze, se modifica después)
0001_01_01_000001_create_cache_table
0001_01_01_000002_create_jobs_table
2026_12_xx_100000_create_tenants_table
2026_12_xx_100001_add_tenant_fields_to_users_table   (tenant_id, role, phone, is_active, unique compuesto)
2026_12_xx_100002_create_business_hours_table
2026_12_xx_100003_create_delivery_zones_table
2026_12_xx_100004_create_addresses_table
2026_12_xx_100005_create_categories_table
2026_12_xx_100006_create_products_table
2026_12_xx_100007_create_modifier_groups_table
2026_12_xx_100008_create_modifier_options_table
2026_12_xx_100009_create_orders_table
2026_12_xx_100010_create_order_items_table
2026_12_xx_100011_create_order_item_options_table
2026_12_xx_100012_create_payments_table
2026_12_xx_100013_create_order_status_histories_table
2026_12_xx_100014_create_notifications_table
```

## 4. Enums (`app/Enums`)

| Enum | Casos | Métodos |
|---|---|---|
| `UserRole` | admin, staff, courier, customer | `label()` |
| `OrderType` | delivery, pickup | `label()` |
| `OrderStatus` | pending, accepted, preparing, ready, on_the_way, delivered, rejected, cancelled, failed | `label()`, `color()`, `isFinal()`, `canTransitionTo()`, `allowedTransitions()` |
| `PaymentMethod` | cash, card | `label()` |
| `PaymentStatus` | pending, paid, failed, refunded | `label()` |

## 5. Seeders (idempotentes)

`DatabaseSeeder` llama a seeders separados, uno por responsabilidad:

| Seeder | Contenido demo |
|---|---|
| `TenantSeeder` | `pizzeria` ("Pizzería Don Mario") y `sushi` ("Sushi Nikko"), con horario de 00:00 a 23:59 para poder probar a cualquier hora |
| `UserSeeder` | Por cada tenant: `admin@{slug}.test`, `staff@{slug}.test`, `courier@{slug}.test`, `cliente@{slug}.test`. Password `password` |
| `DeliveryZoneSeeder` | 3 zonas por tenant (Centro $1.50, Norte $2.50, Sur $3.00) |
| `MenuSeeder` | 3–4 categorías y 8–12 productos por tenant; en la pizzería, el grupo "Tamaño" (obligatorio) y "Extras" (opcional) |
| `AddressSeeder` | 1 dirección para cada cliente demo |
| `OrderSeeder` | 6–10 pedidos en distintos estados, con historial, para que el tablero y el dashboard tengan datos. Se crean mediante la acción `PlaceOrder` / `TransitionOrder` para respetar las reglas |

Reglas:
- Usar `firstOrCreate` y `updateOrCreate` con claves naturales (slug, email, nombre).
- Crear los registros a través de relaciones (`$tenant->categories()->firstOrCreate(...)`) para heredar el `tenant_id`.
- **No** usar `WithoutModelEvents`.
- Durante el seeding, fijar el tenant en el contexto con `app(TenantManager::class)->setTenant($tenant)` antes de crear sus datos.

## 6. Factories

Hay una por modelo: `TenantFactory`, `UserFactory` (con estados `admin()`, `staff()`, `courier()`, `customer()`), `CategoryFactory`, `ProductFactory` (`unavailable()`), `DeliveryZoneFactory`, `AddressFactory`, `OrderFactory` (con estados por `status`), `OrderItemFactory` y `PaymentFactory`.
