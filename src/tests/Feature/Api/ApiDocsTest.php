<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

/**
 * Swagger UI (/docs/api) con el OpenAPI que genera Scramble: visible en
 * desarrollo, bloqueada en producción (gate viewApiDocs en AppServiceProvider).
 */
class ApiDocsTest extends TestCase
{
    private function central(string $path): string
    {
        return 'http://'.config('app.central_domain').$path;
    }

    public function test_openapi_document_lists_every_api_endpoint(): void
    {
        $spec = $this->getJson($this->central('/docs/api.json'))->assertOk()->json();

        $this->assertSame('Delivery Demo · API', $spec['info']['title']);
        $this->assertEqualsCanonicalizing(
            ['/', '/login', '/logout', '/me', '/productos', '/pedidos', '/pedidos/{order}', '/pedidos/{order}/estado', '/pedidos/{order}/comprobante'],
            array_keys($spec['paths']),
        );

        // Login e índice son públicos; el resto exige el token Bearer.
        $this->assertSame([], $spec['paths']['/login']['post']['security']);
        $this->assertSame([], $spec['paths']['/']['get']['security']);
        $this->assertArrayHasKey('http', $spec['components']['securitySchemes']);
        $this->assertArrayNotHasKey('security', $spec['paths']['/pedidos']['post']);
    }

    public function test_docs_page_renders_in_development(): void
    {
        $this->get($this->central('/docs/api'))
            ->assertOk()
            ->assertSee('Delivery Demo · API')
            ->assertSee('SwaggerUIBundle')
            ->assertSee('class="dark-mode"', false)
            ->assertDontSee('stoplight');
    }

    public function test_docs_are_hidden_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get($this->central('/docs/api'))->assertForbidden();
        $this->getJson($this->central('/docs/api.json'))->assertForbidden();
    }

    public function test_docs_can_be_enabled_on_purpose_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['delivery.api_docs' => true]);

        $this->getJson($this->central('/docs/api.json'))->assertOk();
    }
}
