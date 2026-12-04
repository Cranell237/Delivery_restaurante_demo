# 02 · Requerimientos funcionales

> La prioridad sigue el método **MoSCoW**:
> - **M** = Must: obligatorio para el MVP.
> - **S** = Should: importante.
> - **C** = Could: deseable.
> - **W** = Won't: no se hará ahora.
>
> Formato de ID: `RF-<MÓDULO>-<nn>`. Las reglas que se citan (`RN-xx`) están en [03-reglas-de-negocio](03-reglas-de-negocio.md).

Módulos:
- **TEN**: plataforma y tenants
- **AUT**: autenticación y usuarios
- **CFG**: configuración del restaurante
- **MEN**: menú
- **CAT**: catálogo y carrito
- **CHK**: checkout
- **PED**: gestión de pedidos
- **REP**: reparto
- **CLI**: área del cliente
- **NOT**: notificaciones
- **DSH**: dashboard y reportes

---

## TEN · Plataforma y tenants

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-TEN-01 | El dominio central muestra un landing de la plataforma con un botón "Registra tu restaurante" | Visitante | M |
| RF-TEN-02 | Registro de un restaurante: nombre del restaurante, nombre del administrador, email y contraseña. El sistema genera un `slug` único (sufijo `-1`, `-2`… si ya existe) y crea el tenant y el usuario `admin` en **una transacción** | Visitante | M |
| RF-TEN-03 | Después de registrarse, el usuario es redirigido a `{slug}.localhost:8002/login` | Sistema | M |
| RF-TEN-04 | El middleware `ResolveTenant` resuelve el subdominio comparándolo contra `CENTRAL_DOMAIN`. Si el subdominio no existe devuelve 404; si el tenant está inactivo muestra la página "restaurante no disponible" | Sistema | M |
| RF-TEN-05 | Todos los modelos de negocio usan el trait `BelongsToTenant` (global scope + asignación automática de `tenant_id`) | Sistema | M |
| RF-TEN-06 | Un usuario autenticado que entra al subdominio de otro tenant es redirigido al suyo (o se le cierra la sesión si es cliente) | Sistema | M |
| RF-TEN-07 | El dominio central muestra un directorio público de restaurantes activos | Visitante | C |

## AUT · Autenticación, usuarios y roles

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-AUT-01 | Login, logout, recuperación de contraseña y perfil con Breeze, todo dentro del subdominio | Todos | M |
| RF-AUT-02 | Registro de **cliente** en el subdominio del restaurante: nombre, email, teléfono y contraseña. Queda con rol `customer` y el `tenant_id` de ese restaurante | Visitante | M |
| RF-AUT-03 | El email es único **por tenant** (`unique(tenant_id, email)`). El login filtra por el tenant actual | Sistema | M |
| RF-AUT-04 | Los roles se manejan con un Enum `UserRole`: `admin`, `staff`, `courier`, `customer` | Sistema | M |
| RF-AUT-05 | El administrador puede crear, editar y desactivar usuarios del personal (`staff`, `courier`). Un usuario desactivado no puede iniciar sesión | Admin | M |
| RF-AUT-06 | Autorización con **Policies** y Gates por rol en cada recurso (menú, pedidos, configuración, usuarios) | Sistema | M |
| RF-AUT-07 | Después del login se redirige según el rol: admin/staff → tablero de pedidos; courier → mis entregas; customer → menú | Sistema | M |
| RF-AUT-08 | El cliente puede pedir **sin crear cuenta** (checkout como invitado, con nombre, teléfono y email) | Visitante | C |

## CFG · Configuración del restaurante

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-CFG-01 | Editar los datos del restaurante: nombre, teléfono, dirección, descripción, logo (subida de imagen) y moneda | Admin | M |
| RF-CFG-02 | Horario semanal de atención: por cada día, hora de apertura y cierre, o "cerrado". Se permiten varios turnos por día | Admin | M |
| RF-CFG-03 | Interruptor manual "Abierto / Pausado" para dejar de recibir pedidos aunque esté dentro del horario | Admin, Staff | M |
| RF-CFG-04 | CRUD de **zonas de reparto**: nombre, costo de envío, pedido mínimo, tiempo estimado (min) y activa/inactiva | Admin | M |
| RF-CFG-05 | Activar o desactivar los tipos de servicio: entrega a domicilio y/o retiro en local | Admin | M |
| RF-CFG-06 | Tiempo base de preparación (minutos) que se usa para calcular la hora estimada | Admin | S |
| RF-CFG-07 | Activar o desactivar los métodos de pago: efectivo y tarjeta (simulada) | Admin | S |

## MEN · Gestión del menú

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-MEN-01 | CRUD de **categorías**: nombre, orden de visualización y activa/inactiva | Admin | M |
| RF-MEN-02 | CRUD de **productos**: categoría, nombre, descripción, precio, imagen y disponible sí/no | Admin | M |
| RF-MEN-03 | Marcar un producto como "agotado" rápidamente desde el tablero, sin entrar al CRUD | Admin, Staff | M |
| RF-MEN-04 | Reordenar categorías y productos | Admin | S |
| RF-MEN-05 | **Grupos de modificadores** por producto (p. ej. "Tamaño" obligatorio con 1 opción; "Extras" opcional con 0–3 opciones). Cada opción tiene un precio adicional | Admin | S |
| RF-MEN-06 | Borrado lógico (`SoftDeletes`) de productos, para no romper los pedidos históricos | Sistema | M |
| RF-MEN-07 | Búsqueda y filtro de productos por categoría en el panel de administración | Admin | C |

## CAT · Catálogo público y carrito

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-CAT-01 | La página principal del subdominio muestra el menú agrupado por categoría (solo categorías y productos activos), con el estado "Abierto / Cerrado" y el horario | Visitante | M |
| RF-CAT-02 | Agregar un producto al carrito eligiendo cantidad, modificadores y una nota ("sin cebolla") | Visitante, Cliente | M |
| RF-CAT-03 | Carrito lateral con Livewire: cambiar cantidades, quitar productos, ver subtotal. Se actualiza sin recargar la página | Visitante, Cliente | M |
| RF-CAT-04 | El carrito se guarda en sesión y se conserva al iniciar sesión | Sistema | M |
| RF-CAT-05 | Si el restaurante está cerrado o pausado se puede ver el menú, pero el botón de checkout queda bloqueado con un mensaje | Sistema | M |
| RF-CAT-06 | Buscador de productos en el menú | Visitante | C |

## CHK · Checkout y creación del pedido

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-CHK-01 | Para hacer checkout hay que iniciar sesión como cliente (ver RF-AUT-08 para invitados) | Cliente | M |
| RF-CHK-02 | Elegir el tipo de pedido: **entrega a domicilio** o **retiro en local** | Cliente | M |
| RF-CHK-03 | En entrega a domicilio se elige una dirección guardada o se crea una nueva (calle, número, referencia y **zona**). Se muestra el costo de envío de esa zona | Cliente | M |
| RF-CHK-04 | Elegir el método de pago: **efectivo** (campo opcional "pago con $X" para calcular el vuelto) o **tarjeta simulada** | Cliente | M |
| RF-CHK-05 | Resumen antes de confirmar: líneas, subtotal, envío, total y tiempo estimado | Cliente | M |
| RF-CHK-06 | Al confirmar, el **servidor** vuelve a validar todo (RN-01 a RN-08), recalcula los totales, crea el pedido con sus líneas y el pago en **una transacción** y vacía el carrito | Sistema | M |
| RF-CHK-07 | Se genera un código de pedido legible y único por tenant (`ACM-000123`) | Sistema | M |
| RF-CHK-08 | Pantalla de confirmación con el código y un enlace al seguimiento | Cliente | M |
| RF-CHK-09 | Se impide el doble envío del formulario (botón deshabilitado + clave de idempotencia) | Sistema | S |

## PED · Gestión de pedidos (personal)

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-PED-01 | **Tablero** Livewire con columnas por estado: Pendiente · Aceptado · En preparación · Listo · En camino. Se refresca con `wire:poll` | Staff, Admin | M |
| RF-PED-02 | Aviso visual (y sonoro, opcional) cuando entra un pedido nuevo | Staff | S |
| RF-PED-03 | Detalle del pedido: cliente, teléfono, tipo, dirección, líneas con modificadores y notas, totales, pago e historial de estados | Staff, Admin | M |
| RF-PED-04 | **Aceptar** un pedido pendiente, ajustando opcionalmente el tiempo estimado | Staff, Admin | M |
| RF-PED-05 | **Rechazar** un pedido pendiente indicando un motivo obligatorio | Staff, Admin | M |
| RF-PED-06 | Avanzar el estado según la máquina de estados (RN-10). Solo se muestran los botones de las transiciones válidas | Staff, Admin | M |
| RF-PED-07 | Cada cambio de estado queda en `order_status_histories` (estado anterior, estado nuevo, usuario, fecha y nota) | Sistema | M |
| RF-PED-08 | Cancelar un pedido aceptado (con motivo), solo el administrador | Admin | S |
| RF-PED-09 | Listado histórico de pedidos con filtros por fecha, estado, tipo y código, con paginación | Staff, Admin | M |
| RF-PED-10 | Vista de impresión ("comanda") del pedido para la cocina | Staff | C |

## REP · Reparto

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-REP-01 | Asignar un repartidor activo a un pedido de entrega en estado `listo` | Staff, Admin | M |
| RF-REP-02 | El repartidor ve en una vista móvil **sus** pedidos asignados: dirección, referencia, teléfono, total a cobrar y si es en efectivo | Courier | M |
| RF-REP-03 | El repartidor marca "En camino" y luego "Entregado" | Courier | M |
| RF-REP-04 | Al marcar "Entregado" un pedido en efectivo, el pago pasa a `pagado` | Sistema | M |
| RF-REP-05 | El repartidor puede reportar "No se pudo entregar" con un motivo, y el pedido pasa a `fallido` | Courier | S |
| RF-REP-06 | Un repartidor no puede ver los pedidos de otro repartidor (Policy) | Sistema | M |

## CLI · Área del cliente

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-CLI-01 | **Seguimiento** del pedido con una línea de tiempo de estados y la hora estimada, actualizado con `wire:poll` | Cliente | M |
| RF-CLI-02 | "Mis pedidos": historial con estado, fecha y total | Cliente | M |
| RF-CLI-03 | Cancelar un pedido propio **solo** si sigue `pendiente` (RN-12) | Cliente | M |
| RF-CLI-04 | CRUD de direcciones guardadas | Cliente | S |
| RF-CLI-05 | "Repetir pedido": vuelve a cargar las líneas en el carrito (solo las disponibles) | Cliente | C |
| RF-CLI-06 | Calificar un pedido entregado (1–5 estrellas y comentario) | Cliente | C |

## NOT · Notificaciones

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-NOT-01 | Correo al cliente cuando el pedido se crea, se acepta o se rechaza, sale en camino y se entrega (enviado **por cola**) | Sistema | M |
| RF-NOT-02 | Notificación en la app (canal `database`) al personal cuando entra un pedido nuevo | Sistema | S |
| RF-NOT-03 | Las notificaciones salen de **Eventos/Listeners** (`OrderPlaced`, `OrderStatusChanged`) | Sistema | M |
| RF-NOT-04 | Ícono de campana con las notificaciones no leídas | Staff, Cliente | C |

## AUTO · Procesos automáticos

| ID | Requerimiento | Prior. |
|---|---|---|
| RF-AUTO-01 | El scheduler, cada minuto, **rechaza automáticamente** los pedidos `pendiente` que superan N minutos (configurable, por defecto 10) con el motivo "No aceptado a tiempo", y avisa al cliente | M |
| RF-AUTO-02 | Tarea diaria que limpia sesiones y carritos vencidos | C |
| RF-AUTO-03 | Los jobs fallidos se registran en `failed_jobs` y se pueden reintentar con `queue:retry` | M |

## DSH · Dashboard y reportes

| ID | Requerimiento | Actor | Prior. |
|---|---|---|---|
| RF-DSH-01 | Dashboard del día: número de pedidos, ventas totales, ticket promedio y pedidos por estado | Admin | M |
| RF-DSH-02 | Top 5 de productos más vendidos (rango de fechas) | Admin | S |
| RF-DSH-03 | Ventas por día de los últimos 7 o 30 días (gráfico simple) | Admin | S |
| RF-DSH-04 | Tiempo promedio de preparación y de entrega | Admin | C |
| RF-DSH-05 | Exportar los pedidos a CSV | Admin | C |
