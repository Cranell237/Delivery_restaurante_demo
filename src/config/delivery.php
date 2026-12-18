<?php

/*
|--------------------------------------------------------------------------
| Configuración del negocio (ENV-07 / RNF-MAN-06)
|--------------------------------------------------------------------------
|
| Valores por defecto de las reglas de negocio. Se leen con
| config('delivery.<clave>'). Los que dependen del entorno pueden
| sobrescribirse desde .env.
|
*/

return [

    // Moneda por defecto para un restaurante nuevo (SUP-03).
    'default_currency' => env('DELIVERY_DEFAULT_CURRENCY', 'USD'),

    // RF-CFG-01 / RNF-USA-03: monedas que puede elegir un restaurante (código => [nombre, símbolo]).
    'currencies' => [
        'USD' => ['Dólar estadounidense (USD)', '$'],
        'EUR' => ['Euro (EUR)', '€'],
        'PEN' => ['Sol peruano (PEN)', 'S/'],
        'COP' => ['Peso colombiano (COP)', '$'],
        'MXN' => ['Peso mexicano (MXN)', '$'],
    ],

    // RF-TEN-02: subdominios que no se pueden asignar a un restaurante.
    'reserved_slugs' => ['www', 'admin', 'api', 'app', 'mail', 'mailpit', 'static', 'assets'],

    'orders' => [
        // RN-42 / RF-AUTO-01: minutos que un pedido puede seguir "pendiente"
        // antes de que el scheduler lo rechace automáticamente.
        'auto_reject_minutes' => (int) env('DELIVERY_AUTO_REJECT_MINUTES', 10),

        // RN-03: cantidad permitida por línea del pedido.
        'min_quantity' => 1,
        'max_quantity' => 50,

        // RN-50: dígitos de la secuencia del código de pedido (PIZ-000123).
        'code_padding' => 6,

        // RN-41: rango de minutos de preparación que el operador puede fijar al aceptar.
        'prep_minutes_min' => 5,
        'prep_minutes_max' => 120,
        'default_prep_minutes' => 20,
    ],

    // Inventario (caso práctico U3 T4): con N unidades o menos la tienda muestra "¡Últimas N!".
    'stock' => [
        'low_threshold' => 5,
        'max' => 99999,
    ],

    // Menú en caché (tienda web y GET /api/productos): segundos que vive la copia.
    // Se borra antes si cambia el menú o el stock. 0 = sin caché.
    'menu_cache_seconds' => (int) env('DELIVERY_MENU_CACHE_SECONDS', 60),

    // Datos demo en el primer arranque del despliegue (comando delivery:demo).
    'demo_data' => (bool) env('DEMO_DATA', false),

    // Documentación Swagger/OpenAPI (/docs/api). En producción está cerrada
    // salvo que se active a propósito (p. ej. para una demostración).
    'api_docs' => (bool) env('DELIVERY_API_DOCS', false),

    // Comprobante PDF (caso práctico U3 T4): disco privado (storage/app/private),
    // nunca el público: solo se descarga pasando por la policy del pedido.
    'receipts' => [
        'disk' => 'local',
    ],

    // Row Level Security (caso práctico U3 T4): durante cada petición de un
    // restaurante la conexión pasa a este rol sin privilegios y PostgreSQL
    // solo deja ver/escribir filas con tenant_id = app.current_tenant.
    'rls' => [
        'enabled' => (bool) env('DELIVERY_RLS', true),
        'role' => 'delivery_tenant',
        'setting' => 'app.current_tenant',
    ],

    // RNF-REN-03: intervalo de refresco (wire:poll) en segundos.
    'polling' => [
        'board_seconds' => (int) env('DELIVERY_BOARD_POLL_SECONDS', 5),
        'tracking_seconds' => (int) env('DELIVERY_TRACKING_POLL_SECONDS', 10),
    ],

    // RN-31: tarjetas de prueba del pago simulado (SUP-04).
    'fake_card' => [
        'approved' => '4242424242424242',
        'declined' => '4000000000000002',
    ],

    // RNF-SEG-06: subida de imágenes (logo, productos).
    'uploads' => [
        'max_kb' => 2048,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    // RNF-REN-05: elementos por página en listados.
    'per_page' => 15,

];
