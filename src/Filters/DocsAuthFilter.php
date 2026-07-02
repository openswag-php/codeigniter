<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use OpenSwag\CodeIgniter\Auth\DocsAuthGate;
use OpenSwag\CodeIgniter\Config\OpenSwag;

/**
 * Guards the docs routes with HTTP basic auth or a `?key=` API key.
 * Registered as the `openswagauth` filter alias via the module Registrar;
 * a no-op while docs_auth is disabled.
 */
class DocsAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $gate = new DocsAuthGate(config(OpenSwag::class)->docsAuth ?? []);

        $username = $request->getServer('PHP_AUTH_USER');
        $password = $request->getServer('PHP_AUTH_PW');
        $apiKey = $request instanceof IncomingRequest ? $request->getGet('key') : null;

        $denial = $gate->check(
            is_string($username) ? $username : null,
            is_string($password) ? $password : null,
            is_string($apiKey) ? $apiKey : null,
        );

        if ($denial === null) {
            return null;
        }

        $response = service('response')
            ->setStatusCode($denial['status'])
            ->setBody($denial['body']);

        foreach ($denial['headers'] as $name => $value) {
            $response->setHeader($name, $value);
        }

        return $response;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
