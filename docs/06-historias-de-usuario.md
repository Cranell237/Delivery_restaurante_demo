# 06 · Historias de usuario y criterios de aceptación

> Estas son las historias de los flujos principales. Los criterios están en formato *Dado / Cuando / Entonces* y sirven como base para los Feature tests.

---

### HU-01 · Registrar mi restaurante (RF-TEN-02, RF-TEN-03)
**Como** dueño de un restaurante **quiero** registrarlo en la plataforma **para** recibir pedidos en línea.
- Dado que estoy en `localhost:8002/register`, cuando envío "Pizzería Don Mario", mi nombre, email y contraseña, entonces se crea el tenant `pizzeria-don-mario`, quedo como `admin` y se me redirige a `pizzeria-don-mario.localhost:8002/login`.
- Dado que el slug ya existe, cuando registro el mismo nombre, entonces el slug resultante es `pizzeria-don-mario-1`.
- Dado que estoy en un subdominio, cuando abro `/register` de plataforma, entonces se muestra el registro de **cliente**, no el de restaurante.

### HU-02 · Armar el menú (RF-MEN-01, 02, 05)
**Como** administrador **quiero** crear categorías, productos y extras **para** que los clientes puedan pedir.
- Dado un producto con precio ≤ 0, cuando lo guardo, entonces veo un error de validación.
- Dado un producto marcado como "no disponible", cuando un cliente ve el menú, entonces el producto aparece como "Agotado" y no se puede agregar.
- Dado el grupo "Tamaño" con min=1 y max=1, cuando un cliente agrega la pizza sin elegir tamaño, entonces no se agrega y ve el mensaje "Elige un tamaño".

### HU-03 · Configurar zonas y horario (RF-CFG-02, 04)
**Como** administrador **quiero** definir dónde entrego y cuánto cobro **para** controlar los costos.
- Dada la zona "Norte" con envío $2.50 y mínimo $10, cuando un cliente de esa zona tiene un subtotal de $8, entonces no puede confirmar y ve "Pedido mínimo para Norte: $10.00".
- Dado que hoy está fuera del horario, cuando un cliente abre el menú, entonces ve "Cerrado · abre a las 12:00" y el checkout está bloqueado.

### HU-04 · Hacer un pedido a domicilio (RF-CAT-02…RF-CHK-08)
**Como** cliente **quiero** elegir productos, mi dirección y el método de pago **para** recibir la comida en casa.
- Dado un carrito con 2 pizzas de $8 y la zona Centro ($1.50), cuando confirmo pagando en efectivo con $20, entonces se crea el pedido `PIZ-000001` en estado `pendiente` con subtotal $16.00, envío $1.50 y total $17.50, el pago queda `pendiente` y el vuelto informado es $2.50.
- Dado que el administrador pausó el restaurante mientras yo estaba en el checkout, cuando confirmo, entonces el pedido **no** se crea y veo "El restaurante no está recibiendo pedidos".
- Dado que alguien manipula el precio en el request, cuando confirmo, entonces el total se calcula con los precios de la BD.
- Dado que pago con la tarjeta `4000 0000 0000 0002`, cuando confirmo, entonces el pedido no se crea y veo "Pago rechazado".
- Cuando se crea el pedido, entonces recibo un correo de confirmación (visible en Mailpit).

### HU-05 · Recibir y preparar pedidos (RF-PED-01…07)
**Como** operador **quiero** ver los pedidos nuevos y avanzarlos **para** que la cocina trabaje en orden.
- Dado un pedido nuevo, cuando pasan como máximo 5 s, entonces aparece en la columna "Pendiente" del tablero sin recargar la página.
- Dado un pedido `pendiente`, cuando pulso "Aceptar" con 25 min, entonces pasa a `aceptado`, `estimated_at` = ahora + 25 + ETA de la zona, se crea un registro en el historial y el cliente recibe un correo.
- Dado un pedido `pendiente`, cuando pulso "Rechazar" sin motivo, entonces veo un error de validación.
- Dado un pedido `entregado`, cuando intento cambiarlo a `en_preparacion` (por ejemplo con un request manual), entonces la acción falla y el estado no cambia.
- Dados dos operadores que aceptan el mismo pedido al mismo tiempo, entonces solo se registra una transición.

### HU-06 · Entregar pedidos (RF-REP-01…06)
**Como** repartidor **quiero** ver mis entregas **para** llevarlas al cliente y cobrar.
- Dado un pedido de entrega `listo` con el repartidor Juan asignado, cuando Juan entra a "Mis entregas", entonces lo ve con la dirección, el teléfono y "Cobrar $17.50 en efectivo (vuelto $2.50)".
- Dado un pedido asignado a otro repartidor, cuando Juan intenta abrirlo, entonces recibe un 403.
- Cuando Juan marca "Entregado" un pedido en efectivo, entonces el pedido queda `entregado` y el pago `pagado`.

### HU-07 · Seguir mi pedido (RF-CLI-01…03)
**Como** cliente **quiero** ver en qué estado está mi pedido **para** saber cuándo llega.
- Dado mi pedido `en_preparacion`, cuando abro el seguimiento, entonces veo la línea de tiempo con los estados alcanzados y la hora estimada, y se actualiza sola cada 10 s.
- Dado mi pedido `pendiente`, cuando pulso "Cancelar", entonces pasa a `cancelado`; si ya está `aceptado`, el botón no aparece y el servidor rechaza la acción.
- Dado el pedido de otro cliente, cuando abro su URL, entonces recibo un 403/404.

### HU-08 · Rechazo automático (RF-AUTO-01)
**Como** cliente **quiero** que mi pedido no quede pendiente para siempre **para** poder pedir en otro lugar.
- Dado un pedido `pendiente` creado hace 11 min (con un límite de 10), cuando corre el scheduler, entonces pasa a `rechazado` con el motivo "No aceptado a tiempo", el historial registra `user_id = null` y se me notifica.

### HU-09 · Ver cómo va el negocio (RF-DSH-01…03)
**Como** administrador **quiero** ver las ventas del día **para** tomar decisiones.
- Dados 5 pedidos entregados hoy por un total de $100 y 1 cancelado, cuando abro el dashboard, entonces veo "Pedidos: 6 · Ventas: $100.00 · Ticket promedio: $20.00". Los cancelados y rechazados no suman en las ventas.

### HU-10 · Aislamiento entre restaurantes (RNF-SEG-01)
**Como** dueño **quiero** que otros restaurantes no vean mis datos **para** proteger mi negocio.
- Dado que estoy logueado en `pizzeria`, cuando pido `/orders/{id}` con un pedido de `sushi`, entonces recibo un 404.
- Dado el subdominio `noexiste.localhost:8002`, entonces recibo un 404.
