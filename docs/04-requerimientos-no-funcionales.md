# 04 · Requerimientos no funcionales

## 1. Seguridad

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-SEG-01 | Aislamiento de tenants: ninguna consulta de un modelo de negocio devuelve datos de otro tenant (global scope + tests específicos) | M |
| RNF-SEG-02 | Autorización con Policies en **cada** acción de controlador y componente Livewire (`$this->authorize(...)`) | M |
| RNF-SEG-03 | Validación con **Form Requests** en los controladores y `rules()` en Livewire; nunca se usa directamente `$request->all()` | M |
| RNF-SEG-04 | Protección CSRF (por defecto en Laravel) y contraseñas con `hashed` (bcrypt) | M |
| RNF-SEG-05 | Rate limiting: login (5 intentos por minuto) y checkout (10 por minuto por usuario) | S |
| RNF-SEG-06 | Imágenes subidas: solo `jpg/png/webp`, máximo 2 MB, guardadas en el disco `public` con `storage:link` | M |
| RNF-SEG-07 | Las propiedades públicas de Livewire que guardan IDs se validan en el servidor; se usa `#[Locked]` en las que no deben cambiar | M |
| RNF-SEG-08 | No se guardan datos completos de tarjeta (RN-32) | M |
| RNF-SEG-09 | No hay credenciales en el código; todo va por `.env` o `environment` de Docker | M |

## 2. Integridad de datos

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-INT-01 | La creación del pedido y los cambios de estado van en `DB::transaction` | M |
| RNF-INT-02 | Las FK tienen una política explícita: `cascadeOnDelete` para datos que dependen del padre, `restrictOnDelete` para referencias históricas (los productos de un pedido) y `nullOnDelete` para las opcionales | M |
| RNF-INT-03 | Restricciones `CHECK` en Postgres para montos ≥ 0 y cantidad > 0 | S |
| RNF-INT-04 | Índices únicos compuestos: `(tenant_id, email)`, `(tenant_id, code)`, `(tenant_id, slug)` donde aplique | M |
| RNF-INT-05 | Índices en las columnas de filtro frecuente: `orders(tenant_id, status, created_at)`, `orders(courier_id)` | S |

## 3. Rendimiento

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-REN-01 | Respuesta de páginas ≤ 500 ms en el entorno Docker local (igual que el proyecto base: volúmenes nativos + opcache) | M |
| RNF-REN-02 | Sin consultas N+1: eager loading (`with`) en los listados. En local se activa `Model::preventLazyLoading()` | M |
| RNF-REN-03 | Polling del tablero cada 5 s y del seguimiento del cliente cada 10 s (configurable) | M |
| RNF-REN-04 | Los correos y notificaciones van en cola; el request del checkout no espera el envío de correos | M |
| RNF-REN-05 | Listados paginados (15–25 por página) | M |

## 4. Usabilidad

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-USA-01 | Diseño responsivo, **mobile-first** para el catálogo, el checkout y la vista del repartidor | M |
| RNF-USA-02 | Interfaz y mensajes de validación en español (`lang/es`) | M |
| RNF-USA-03 | Los montos se muestran con el formato de la moneda del tenant (`$ 12.50`) | M |
| RNF-USA-04 | Mensajes flash de éxito o error después de cada acción | M |
| RNF-USA-05 | Los estados del pedido tienen un color y una etiqueta consistentes (método `label()` y `color()` en el Enum) | S |
| RNF-USA-06 | Accesibilidad básica: labels en los inputs, contraste suficiente y foco visible | S |

## 5. Mantenibilidad y arquitectura

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-MAN-01 | Estructura de capas: Controllers / Livewire (delgados) → **Actions/Services** (lógica de negocio: `PlaceOrder`, `TransitionOrder`, `CalculateOrderTotals`) → Models | M |
| RNF-MAN-02 | Enums de PHP para roles, estados del pedido, estados del pago, tipo de pedido y método de pago, con cast en los modelos | M |
| RNF-MAN-03 | Multi-tenant replicado del proyecto base: `TenantManager` (singleton), `ResolveTenant` (middleware) y `BelongsToTenant` (trait) | M |
| RNF-MAN-04 | Código en estilo PSR-12, verificado con Laravel Pint | M |
| RNF-MAN-05 | Nombres de tablas y columnas en inglés (convención Laravel); la interfaz en español | M |
| RNF-MAN-06 | Configuración del negocio en `config/delivery.php`, no valores escritos directamente en el código | S |

## 6. Calidad y pruebas

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-QA-01 | Factories para **todos** los modelos del dominio | M |
| RNF-QA-02 | Feature tests de: aislamiento de tenants, checkout (camino feliz y cada RN-01…RN-09), máquina de estados (transiciones válidas e inválidas), Policies por rol y rechazo automático | M |
| RNF-QA-03 | Unit tests de `CalculateOrderTotals` y de `OrderStatus::canTransitionTo()` | M |
| RNF-QA-04 | Los tests corren en **PostgreSQL** (una BD `delivery_test` en el mismo servicio `db`), no en SQLite, para detectar diferencias reales (corrige el punto débil del proyecto base) | S |
| RNF-QA-05 | `php artisan test` pasa en verde antes de cerrar cada fase | M |

## 7. Operación (entorno de desarrollo)

| ID | Requerimiento | Prior. |
|---|---|---|
| RNF-OPE-01 | Un equipo nuevo levanta el proyecto siguiendo solo el README (menos de 10 comandos) | M |
| RNF-OPE-02 | El seeder es **idempotente** (`firstOrCreate` / `updateOrCreate`) y **no** usa `WithoutModelEvents` | M |
| RNF-OPE-03 | En local se registran las consultas SQL en el log (`DB::listen`, como en el proyecto base), y se puede desactivar con una variable de entorno | C |
| RNF-OPE-04 | Logs de cambios de estado y de fallos de jobs en `storage/logs` | S |
