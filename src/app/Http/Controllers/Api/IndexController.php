<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * GET /api → índice público de la API: qué es, cómo autenticarse y qué
 * endpoints hay. Así abrir /api en el navegador no da 404.
 */
#[Group('Índice', weight: 0)]
class IndexController extends Controller
{
    /**
     * Índice de la API.
     *
     * Público. Lista los endpoints y cómo autenticarse.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name').' API',
            'description' => __('API REST sin estado para pedidos de delivery. El restaurante se toma del token.'),
            'auth' => [
                'login' => 'POST '.route('api.login').' {restaurant, email, password}',
                'header' => 'Authorization: Bearer <token>',
                'accept' => 'Accept: application/json',
            ],
            'endpoints' => [
                ['method' => 'POST', 'path' => '/api/login', 'auth' => false, 'description' => __('Obtener un token')],
                ['method' => 'POST', 'path' => '/api/logout', 'auth' => true, 'description' => __('Revocar el token actual')],
                ['method' => 'GET', 'path' => '/api/me', 'auth' => true, 'description' => __('Usuario y restaurante del token')],
                ['method' => 'GET', 'path' => '/api/productos', 'auth' => true, 'description' => __('Catálogo disponible')],
                ['method' => 'GET', 'path' => '/api/pedidos', 'auth' => true, 'description' => __('Listar pedidos según el rol')],
                ['method' => 'POST', 'path' => '/api/pedidos', 'auth' => true, 'description' => __('Crear un pedido (201)')],
                ['method' => 'GET', 'path' => '/api/pedidos/{id}', 'auth' => true, 'description' => __('Detalle de un pedido')],
                ['method' => 'PUT', 'path' => '/api/pedidos/{id}/estado', 'auth' => true, 'description' => __('Cambiar el estado')],
                ['method' => 'GET', 'path' => '/api/pedidos/{id}/comprobante', 'auth' => true, 'description' => __('PDF del comprobante')],
            ],
            // Swagger UI (OpenAPI generado por Scramble), si está habilitado en este entorno.
            'docs' => Gate::allows('viewApiDocs') ? url('/docs/api') : null,
            'examples' => 'docs/api.http',
        ], options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
