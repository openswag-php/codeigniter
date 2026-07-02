<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use OpenSwag\CodeIgniter\Config\OpenSwag;
use OpenSwag\Core\SpecGenerator;

/**
 * Serves the Scalar UI and the OpenAPI JSON spec.
 */
class DocsController extends Controller
{
    public function index(): ResponseInterface
    {
        $config = config(OpenSwag::class);
        $renderer = service('openswagRenderer');

        $specUrl = url_to('openswag_docs_json');
        $title = $config->info['title'] ?? 'API Documentation';

        return $this->response
            ->setContentType('text/html', 'utf-8')
            ->setBody($renderer->render($specUrl, $title));
    }

    public function json(): ResponseInterface
    {
        /** @var SpecGenerator $generator */
        $generator = service('openswag');
        $generator->discoverRoutes();

        return $this->response
            ->setContentType('application/json')
            ->setBody($generator->specJson());
    }
}
