<?php

declare(strict_types=1);

namespace App\Common\Swagger;

use App\Common\Config\EnvValidator;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Builder;
use Psr\Log\NullLogger;

/**
 * Serves self-hosted Swagger UI (/docs) and dynamically generated OpenAPI 3.1 JSON (/docs-json).
 */
final class SwaggerController extends Controller
{
    public function ui(): ResponseInterface
    {
        $swaggerPath = EnvValidator::getSwaggerPath();
        $specUrl     = rtrim($swaggerPath, '/') . '-json';

        $html = <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>API Documentation — CodeIgniter 4 Template</title>
                <link rel="icon" type="image/png" href="/swagger-ui/favicon-32x32.png" sizes="32x32" />
                <link rel="icon" type="image/png" href="/swagger-ui/favicon-16x16.png" sizes="16x16" />
                <link rel="stylesheet" href="/swagger-ui/swagger-ui.css" />
                <style>
                    html { box-sizing: border-box; overflow-y: scroll; }
                    *, *:before, *:after { box-sizing: inherit; }
                    body { margin: 0; background: #fafafa; }
                </style>
            </head>
            <body>
                <div id="swagger-ui"></div>
                <script src="/swagger-ui/swagger-ui-bundle.js" charset="UTF-8"></script>
                <script src="/swagger-ui/swagger-ui-standalone-preset.js" charset="UTF-8"></script>
                <script>
                    window.onload = function () {
                        window.ui = SwaggerUIBundle({
                            url: '{$specUrl}',
                            dom_id: '#swagger-ui',
                            deepLinking: true,
                            persistAuthorization: true,
                            presets: [
                                SwaggerUIBundle.presets.apis,
                                SwaggerUIStandalonePreset
                            ],
                            layout: 'StandaloneLayout'
                        });
                    };
                </script>
            </body>
            </html>
            HTML;

        return $this->response
            ->setStatusCode(200)
            ->setContentType('text/html', 'utf-8')
            ->setBody($html);
    }

    public function json(): ResponseInterface
    {
        $result = (new Builder(new NullLogger()))
            ->setVersion('3.1.0')
            ->addSource(APPPATH)
            ->build();

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/json', 'utf-8')
            ->setBody($result->toJson());
    }
}
