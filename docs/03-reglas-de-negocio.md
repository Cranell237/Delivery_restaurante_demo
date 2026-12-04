# 03 · Reglas de negocio

> Las reglas son invariantes que el **servidor** debe hacer cumplir; no basta con la interfaz. Cada una debe tener al menos un test (ver [04-requerimientos-no-funcionales](04-requerimientos-no-funcionales.md), sección de calidad).

---

## 1. Validaciones del pedido (al confirmar el checkout)

| ID | Regla |
|---|---|
| RN-01 | Solo se aceptan pedidos si el restaurante está **activo**, **no pausado** y **dentro de su horario** en la hora actual (zona horaria `APP_TIMEZONE`) |
| RN-02 | Cada producto del carrito debe existir, pertenecer al tenant, estar **disponible** y su categoría debe estar activa. Si alguno falla, se rechaza el pedido indicando qué productos |
| RN-03 | La cantidad de cada línea debe ser un entero entre 1 y 50 |
| RN-04 | Los modificadores deben respetar su grupo: los obligatorios necesitan al menos `min` opciones, y ningún grupo puede pasar de `max`. Las opciones deben pertenecer a ese producto |
| RN-05 | El tipo de pedido debe estar habilitado por el restaurante (entrega y/o retiro) |
| RN-06 | En entrega a domicilio la dirección debe pertenecer al cliente y su zona debe estar **activa** |
| RN-07 | El **subtotal** debe llegar al pedido mínimo de la zona (en entrega) o al pedido mínimo general (en retiro, si está configurado) |
| RN-08 | En pago en efectivo con "pago con", ese monto debe ser ≥ total |
| RN-09 | El carrito no puede estar vacío |

## 2. Cálculo de montos

| ID | Regla |
|---|---|
| RN-20 | Los montos se guardan como `decimal(10,2)` y se calculan en el servidor; **nunca** se usa un precio enviado por el cliente |
| RN-21 | `precio_unitario_línea = precio_producto + Σ precio_opciones_elegidas` |
| RN-22 | `total_línea = precio_unitario_línea × cantidad` |
| RN-23 | `subtotal = Σ total_línea` |
| RN-24 | `costo_envío = zona.costo_envío` si es entrega; `0` si es retiro |
| RN-25 | `total = subtotal + costo_envío − descuento` (descuento = 0 mientras no haya cupones) |
| RN-26 | **Snapshot**: la línea guarda el nombre y el precio del producto y de las opciones de ese momento. Si después cambia el menú, el pedido no se ve afectado |
| RN-27 | Los precios incluyen impuestos (SUP-03); no se desglosa el IVA |
| RN-28 | `vuelto = pago_con − total` (solo informativo, para el repartidor) |

## 3. Máquina de estados del pedido

Enum `OrderStatus`:

```
                 ┌──────────── rechazado (staff/sistema)
                 │
 pendiente ──────┼──► aceptado ──► en_preparacion ──► listo ──┬──► en_camino ──► entregado
     │           │        │                              │    │        │
     │           │        └──► cancelado (admin)         │    │        └──► fallido (courier)
     └──► cancelado (cliente)                            │    │
                                                         │    └── (solo entrega a domicilio)
                                                         └──► entregado (retiro: cliente recoge)
```

| ID | Regla |
|---|---|
| RN-10 | Transiciones permitidas (cualquier otra lanza una excepción de dominio): |

| Desde | Hacia | Quién | Condición |
|---|---|---|---|
| `pendiente` | `aceptado` | staff, admin | — |
| `pendiente` | `rechazado` | staff, admin, sistema | motivo obligatorio |
| `pendiente` | `cancelado` | cliente dueño, admin | — |
| `aceptado` | `en_preparacion` | staff, admin | — |
| `aceptado` | `cancelado` | admin | motivo obligatorio |
| `en_preparacion` | `listo` | staff, admin | — |
| `listo` | `en_camino` | courier asignado, staff, admin | tipo = entrega y repartidor asignado |
| `listo` | `entregado` | staff, admin | tipo = retiro |
| `en_camino` | `entregado` | courier asignado, admin | — |
| `en_camino` | `fallido` | courier asignado, admin | motivo obligatorio |

| ID | Regla |
|---|---|
| RN-11 | `entregado`, `rechazado`, `cancelado` y `fallido` son **estados finales**; de ahí no se sale |
| RN-12 | El cliente solo puede cancelar mientras el pedido está `pendiente` |
| RN-13 | Cada transición guarda un registro en el historial y actualiza la marca de tiempo correspondiente en `orders` (`accepted_at`, `ready_at`, `delivered_at`, etc.) |
| RN-14 | Cada transición dispara el evento `OrderStatusChanged` |
| RN-15 | Los cambios de estado se hacen con `lockForUpdate` sobre el pedido, para que dos operadores no lo cambien a la vez |
| RN-16 | La transición vive en **un solo lugar** (p. ej. `OrderStatus::canTransitionTo()` + un servicio o acción `TransitionOrder`); los controladores y componentes Livewire no cambian el estado directamente |

## 4. Pagos

Enum `PaymentStatus`: `pendiente`, `pagado`, `fallido`, `reembolsado`.

| ID | Regla |
|---|---|
| RN-30 | **Efectivo**: el pago se crea `pendiente` y pasa a `pagado` cuando el pedido llega a `entregado` |
| RN-31 | **Tarjeta simulada**: se aprueba al confirmar el checkout. El número `4242 4242 4242 4242` se aprueba y `4000 0000 0000 0002` se rechaza. Si se rechaza, el pedido **no se crea** y se muestra un error |
| RN-32 | Solo se guardan los **últimos 4 dígitos** y una referencia simulada; nunca el número completo |
| RN-33 | Si un pedido pagado con tarjeta queda `rechazado` o `cancelado`, el pago pasa a `reembolsado` (simulado) |

## 5. Tiempos

| ID | Regla |
|---|---|
| RN-40 | `hora_estimada = hora_aceptación + tiempo_preparación_restaurante + (tiempo_zona si es entrega)` |
| RN-41 | El operador puede cambiar los minutos de preparación al aceptar (entre 5 y 120) |
| RN-42 | Un pedido `pendiente` por más de `config('delivery.auto_reject_minutes')` (10 por defecto) se rechaza automáticamente (RF-AUTO-01) |

## 6. Código de pedido

| ID | Regla |
|---|---|
| RN-50 | Formato `{PREFIJO}-{secuencia de 6 dígitos}`. El prefijo son las 3 primeras letras del slug en mayúsculas |
| RN-51 | La secuencia es **por tenant** y se calcula dentro de la transacción con bloqueo (o con un contador en `tenants`), para evitar duplicados |
| RN-52 | `unique(tenant_id, code)` en la BD |

## 7. Usuarios y acceso

| ID | Regla |
|---|---|
| RN-60 | Un usuario pertenece a un solo tenant y tiene un solo rol |
| RN-61 | Debe existir siempre al menos un `admin` activo por tenant; el último admin no se puede desactivar ni degradar |
| RN-62 | Un usuario inactivo no puede iniciar sesión, y si tiene una sesión abierta se cierra en su siguiente request |
| RN-63 | Un cliente solo ve sus propios pedidos y direcciones; un repartidor solo ve los pedidos que tiene asignados |
| RN-64 | Solo se puede asignar un repartidor con rol `courier`, activo y del mismo tenant |

## 8. Menú

| ID | Regla |
|---|---|
| RN-70 | Un producto con pedidos asociados no se borra físicamente (SoftDeletes) |
| RN-71 | Una categoría con productos no se puede borrar; solo desactivar |
| RN-72 | Precio del producto > 0; precio de una opción ≥ 0 |
| RN-73 | En un grupo de modificadores `0 ≤ min ≤ max`, y `max ≥ 1` |
