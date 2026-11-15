<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>API Documentation - {{ config('app.name') }}</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.17.14/swagger-ui.css">
        <style>
            body { margin: 0; background: #fafafa; }
            .topbar { display: none; }
        </style>
    </head>
    <body>
        <div id="swagger-ui"></div>

        <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
        <script>
            window.addEventListener('load', function () {
                window.SwaggerUIBundle({
                    url: @json(asset('openapi.yaml')),
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    persistAuthorization: true,
                    tryItOutEnabled: true,
                });
            });
        </script>
    </body>
</html>
