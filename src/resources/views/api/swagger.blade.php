{{-- Swagger UI en /docs/api. El documento OpenAPI ($spec) lo genera Scramble desde el código. --}}
@php($ui = $config->renderer())
<!DOCTYPE html>
{{-- dark-mode: tema oscuro que trae el propio Swagger UI --}}
<html lang="es" class="dark-mode">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $config->get('ui.title') }}</title>
    <link rel="stylesheet" href="{{ $ui->get('cdn') }}/swagger-ui.css" integrity="{{ $ui->get('css_integrity') }}" crossorigin="anonymous">
    <style>body { margin: 0; }</style>
</head>
<body>
    <div id="swagger-ui"></div>

    <script src="{{ $ui->get('cdn') }}/swagger-ui-bundle.js" integrity="{{ $ui->get('js_integrity') }}" crossorigin="anonymous"></script>
    <script>
        SwaggerUIBundle({
            spec: @json($spec),
            dom_id: '#swagger-ui',
            deepLinking: true,
            persistAuthorization: true, // el token pegado en "Authorize" sobrevive a recargar la página
            displayRequestDuration: true,
        });
    </script>
</body>
</html>
