# 00 · Visión, alcance y actores

> Proyecto: **Delivery_restaurante_demo**. Es un sistema SaaS de pedidos en línea para restaurantes, con entrega a domicilio o retiro en local.
> Documentos relacionados: [01-infraestructura](01-infraestructura.md) · [02-requerimientos-funcionales](02-requerimientos-funcionales.md) · [03-reglas-de-negocio](03-reglas-de-negocio.md) · [04-requerimientos-no-funcionales](04-requerimientos-no-funcionales.md) · [05-modelo-de-datos](05-modelo-de-datos.md) · [06-historias-de-usuario](06-historias-de-usuario.md) · [../requerimientos.md](../requerimientos.md)

---

## 1. Problema

Los restaurantes pequeños y medianos reciben pedidos por teléfono y WhatsApp. Esto trae varios problemas:
- se pierden pedidos;
- se cometen errores al anotar los productos o la dirección;
- el cliente no sabe en qué estado está su pedido;
- el dueño no tiene datos de ventas.

## 2. Visión

Es una plataforma donde **cada restaurante tiene su propia tienda en línea** en un subdominio (`{restaurante}.localhost`). En ella:
- el **cliente** arma su pedido desde el menú, elige entrega a domicilio o retiro, paga y sigue el estado en tiempo real;
- el **personal** del restaurante recibe, prepara y despacha los pedidos desde un panel;
- el **repartidor** ve sus entregas asignadas y las marca como entregadas;
- el **administrador** gestiona el menú, los horarios y las zonas de reparto, y ve reportes.

## 3. Objetivos medibles

| ID | Objetivo | Indicador |
|---|---|---|
| OBJ-01 | Digitalizar la toma de pedidos | 100 % de los pedidos registrados en el sistema con un código único |
| OBJ-02 | Reducir los errores del pedido | El total lo calcula siempre el servidor, nunca el cliente |
| OBJ-03 | Dar visibilidad al cliente | Estado del pedido visible y actualizado en ≤ 10 s |
| OBJ-04 | Dar control al restaurante | Reporte diario de ventas, pedidos por estado y productos más vendidos |
| OBJ-05 | Replicar la arquitectura del proyecto base | Multi-tenant por `tenant_id` + subdominio, todo en Docker |

## 4. Alcance

### 4.1 Dentro del alcance (MVP)
1. Registro de restaurantes (tenants) desde el dominio central.
2. Autenticación y roles: administrador, operador, repartidor y cliente.
3. Gestión del menú: categorías, productos, disponibilidad y extras (modificadores).
4. Configuración del restaurante: datos, horarios, zonas de reparto con costo de envío y pedido mínimo.
5. Catálogo público y carrito de compras (Livewire).
6. Checkout: entrega o retiro, dirección, método de pago (efectivo o tarjeta **simulada**) y notas.
7. Ciclo de vida del pedido con máquina de estados e historial.
8. Panel de pedidos para el personal (tipo "tablero de cocina") con actualización automática.
9. Asignación de repartidor y vista móvil del repartidor.
10. Seguimiento del pedido por parte del cliente e historial "Mis pedidos".
11. Notificaciones por correo (Mailpit en desarrollo) y notificaciones dentro de la app.
12. Tareas automáticas: rechazar pedidos no aceptados a tiempo.
13. Dashboard con métricas básicas.

### 4.2 Fuera del alcance (por ahora)
- Pasarela de pago real (Stripe, PayPal, etc.): solo se **simula**.
- Geolocalización y mapas en vivo del repartidor (GPS).
- App móvil nativa (la web será responsiva).
- Facturación electrónica o integración contable.
- Gestión de inventario de insumos o recetas.
- Marketplace con varios restaurantes en un mismo carrito.

### 4.3 Deseables futuros ("Could have")
- Cupones de descuento, reseñas y calificaciones, reportes exportables a CSV, WebSockets (Laravel Reverb) en lugar de polling, API REST para una app móvil.

## 5. Actores (roles)

| Rol | Ámbito | Descripción | Acceso |
|---|---|---|---|
| **Visitante** | Público | Persona no autenticada | Ve el landing central o el menú del restaurante; puede registrarse |
| **Cliente** (`customer`) | Tenant | Comensal que pide comida | Carrito, checkout, mis pedidos, mis direcciones, perfil |
| **Operador** (`staff`) | Tenant | Cajero o cocina del restaurante | Panel de pedidos: aceptar, rechazar, preparar, marcar listo, asignar repartidor |
| **Repartidor** (`courier`) | Tenant | Persona que entrega los pedidos | Lista de entregas asignadas; marca "en camino" y "entregado" |
| **Administrador** (`admin`) | Tenant | Dueño o gerente del restaurante | Todo lo del operador + menú, configuración, horarios, zonas, usuarios del personal y reportes |
| **Sistema** | — | Procesos automáticos (colas y scheduler) | Rechazo por tiempo, correos, cálculo de tiempos estimados |

> Quien registra un restaurante en el dominio central queda como su **administrador**.

## 6. Supuestos y decisiones (por validar con el ingeniero)

| ID | Supuesto / decisión | Alternativa |
|---|---|---|
| SUP-01 | **Multi-tenant**: cada restaurante es un tenant con subdominio (igual que el proyecto base) | Un solo restaurante (sin `tenants`), más simple |
| SUP-02 | El cliente se registra **en cada restaurante**; el email es único **por tenant** (`unique(tenant_id, email)`) | Cuenta de cliente global compartida entre restaurantes |
| SUP-03 | Los precios **incluyen impuestos**; una sola moneda por restaurante (USD por defecto) | Desglose de IVA por línea |
| SUP-04 | El pago con tarjeta es **simulado** (se aprueba o rechaza según el número de prueba) | Integración con Stripe en modo test |
| SUP-05 | El tiempo real se hace con **polling de Livewire** (`wire:poll`, 5–10 s) | Laravel Reverb (WebSockets) |
| SUP-06 | El carrito vive en **sesión** y se valida de nuevo contra la BD en el checkout | Carrito persistido en BD |
| SUP-07 | La zona de reparto se elige de una lista (barrio o sector), no por coordenadas | Polígonos en un mapa |

## 7. Glosario

| Término | Definición |
|---|---|
| Tenant | Restaurante registrado en la plataforma; aísla todos sus datos |
| Dominio central | `localhost:8002`: landing de la plataforma y registro de restaurantes |
| Modificador / Extra | Opción que altera un producto (tamaño, ingrediente extra) y puede sumar precio |
| Zona de reparto | Sector donde el restaurante entrega, con costo de envío, pedido mínimo y tiempo estimado |
| Snapshot de precio | Copia del nombre y el precio del producto en la línea del pedido al momento de comprar |
| Código de pedido | Identificador legible para el cliente, p. ej. `ACM-000123` |
| Tablero | Vista del operador con los pedidos agrupados en columnas por estado |
