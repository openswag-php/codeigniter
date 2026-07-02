<?php

declare(strict_types=1);

/**
 * OpenSwag docs routes — auto-discovered by CI4 module route discovery.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

$prefix = config(\OpenSwag\CodeIgniter\Config\OpenSwag::class)->routePrefix ?? 'api/docs';

$routes->group($prefix, ['namespace' => 'OpenSwag\CodeIgniter\Controllers'], static function ($routes): void {
    $routes->get('/', 'DocsController::index', ['as' => 'openswag_docs_ui', 'filter' => 'openswagauth']);
    $routes->get('json', 'DocsController::json', ['as' => 'openswag_docs_json', 'filter' => 'openswagauth']);
});
