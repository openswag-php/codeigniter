<?php

use OpenSwag\Core\Attributes\OpenApiOperation;
use OpenSwag\Core\Attributes\OpenApiParameter;
use OpenSwag\Core\Attributes\OpenApiResponse;
use OpenSwag\Core\Models\Endpoint;
use OpenSwag\CodeIgniter\Providers\CodeIgniterRouteProvider;

// --- Fixture controllers (plain classes; CI4 base class not required) ---

class Ci4TestUserController
{
    public function index(): void {}
    public function store(): void {}
    public function show(int $id): void {}
    public function nested(int $teamId, string $slug): void {}
}

class Ci4TestAnnotatedController
{
    #[OpenApiOperation(summary: 'List users', description: 'Returns all users', tags: ['Users'])]
    #[OpenApiResponse(status: 200, description: 'Success')]
    public function index(): void {}

    #[OpenApiOperation(summary: 'Show user')]
    #[OpenApiParameter(name: 'id', in: 'path', required: true, type: 'integer', description: 'User ID')]
    public function show(int $id): void {}
}

// --- Tests ---

it('discovers basic routes across verbs', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/users' => '\\Ci4TestUserController::index'],
        'post' => ['api/users' => '\\Ci4TestUserController::store'],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints)->toHaveCount(2);
    expect($endpoints[0])->toBeInstanceOf(Endpoint::class);

    $keys = array_map(fn (Endpoint $e) => $e->method . ' ' . $e->path, $endpoints);
    expect($keys)->toContain('GET /api/users');
    expect($keys)->toContain('POST /api/users');
});

it('converts compiled (:num) placeholders to named integer parameters', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/users/([0-9]+)' => '\\Ci4TestUserController::show/$1'],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints)->toHaveCount(1);
    // Named after the controller method's parameter
    expect($endpoints[0]->path)->toBe('/api/users/{id}');

    $param = $endpoints[0]->parameters[0];
    expect($param->name)->toBe('id');
    expect($param->in)->toBe('path');
    expect($param->required)->toBeTrue();
    expect($param->schema)->toBe(['type' => 'integer']);
});

it('converts (:segment) placeholders to string parameters', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/teams/([0-9]+)/([^/]+)' => '\\Ci4TestUserController::nested/$1/$2'],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints[0]->path)->toBe('/api/teams/{teamId}/{slug}');
    expect($endpoints[0]->parameters[0]->schema)->toBe(['type' => 'integer']);
    expect($endpoints[0]->parameters[1]->schema)->toBe(['type' => 'string']);
});

it('converts the (:hash) placeholder despite inner braces', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/files/([0-9a-f]{32})' => '\\Ci4TestUserController::show/$1'],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints[0]->path)->toBe('/api/files/{id}');
    expect($endpoints[0]->parameters[0]->schema)->toBe(['type' => 'string']);
});

it('falls back to positional parameter names when the method has fewer parameters', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/things/([0-9]+)/([0-9]+)' => '\\Ci4TestUserController::show/$1/$2'],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints[0]->path)->toBe('/api/things/{id}/{param2}');
});

it('skips closures and malformed handlers', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => [
            'api/closure' => static fn () => 'ok',
            'api/no-method' => '\\Ci4TestUserController',
            'api/missing' => '\\App\\Missing\\Controller::index',
            'api/users' => '\\Ci4TestUserController::index',
        ],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints)->toHaveCount(1);
    expect($endpoints[0]->path)->toBe('/api/users');
});

it('skips the OpenSwag docs controller', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => [
            'api/docs' => '\\OpenSwag\\CodeIgniter\\Controllers\\DocsController::index',
            'api/users' => '\\Ci4TestUserController::index',
        ],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints)->toHaveCount(1);
    expect($endpoints[0]->path)->toBe('/api/users');
});

it('extracts attribute metadata', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/users' => '\\Ci4TestAnnotatedController::index'],
    ]);

    $endpoints = $provider->discover();

    expect($endpoints[0]->summary)->toBe('List users');
    expect($endpoints[0]->description)->toBe('Returns all users');
    expect($endpoints[0]->tags)->toBe(['Users']);
    expect($endpoints[0]->responses)->toHaveKey(200);
});

it('lets attribute parameters take precedence over auto-detected path parameters', function () {
    $provider = new CodeIgniterRouteProvider([
        'get' => ['api/users/([0-9]+)' => '\\Ci4TestAnnotatedController::show/$1'],
    ]);

    $endpoints = $provider->discover();

    $pathParams = array_values(array_filter(
        $endpoints[0]->parameters,
        fn ($p) => $p->in === 'path' && $p->name === 'id',
    ));

    expect($pathParams)->toHaveCount(1);
    expect($pathParams[0]->description)->toBe('User ID');
});

it('returns empty array for empty route maps', function () {
    expect((new CodeIgniterRouteProvider([]))->discover())->toBe([]);
    expect((new CodeIgniterRouteProvider(['get' => []]))->discover())->toBe([]);
});

it('builds from any object exposing getRoutes per verb', function () {
    $collection = new class {
        public function getRoutes(?string $verb = null): array
        {
            return $verb === 'get'
                ? ['api/users' => '\\Ci4TestUserController::index']
                : [];
        }
    };

    $provider = CodeIgniterRouteProvider::fromRouteCollection($collection);

    $endpoints = $provider->discover();

    expect($endpoints)->toHaveCount(1);
    expect($endpoints[0]->method)->toBe('GET');
});
