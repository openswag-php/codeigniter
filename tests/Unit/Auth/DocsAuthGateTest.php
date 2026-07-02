<?php

use OpenSwag\CodeIgniter\Auth\DocsAuthGate;

it('allows everything when auth is disabled', function () {
    $gate = new DocsAuthGate(['enabled' => false]);

    expect($gate->check(null, null, null))->toBeNull();
});

it('allows when enabled but no credentials are configured', function () {
    $gate = new DocsAuthGate(['enabled' => true, 'username' => '', 'password' => '', 'api_key' => '']);

    expect($gate->check(null, null, null))->toBeNull();
});

it('allows valid basic auth credentials', function () {
    $gate = new DocsAuthGate(['enabled' => true, 'username' => 'admin', 'password' => 'secret']);

    expect($gate->check('admin', 'secret', null))->toBeNull();
});

it('denies invalid basic auth credentials with a 401 and challenge', function () {
    $gate = new DocsAuthGate([
        'enabled' => true,
        'username' => 'admin',
        'password' => 'secret',
        'realm' => 'My Docs',
    ]);

    $denial = $gate->check('admin', 'wrong', null);

    expect($denial['status'])->toBe(401);
    expect($denial['headers']['WWW-Authenticate'])->toBe('Basic realm="My Docs"');
    expect($denial['body'])->toBe('Unauthorized');
});

it('denies missing basic auth credentials', function () {
    $gate = new DocsAuthGate(['enabled' => true, 'username' => 'admin', 'password' => 'secret']);

    expect($gate->check(null, null, null)['status'])->toBe(401);
});

it('allows a valid API key', function () {
    $gate = new DocsAuthGate(['enabled' => true, 'api_key' => 'sk-123']);

    expect($gate->check(null, null, 'sk-123'))->toBeNull();
});

it('denies an invalid or missing API key', function () {
    $gate = new DocsAuthGate(['enabled' => true, 'api_key' => 'sk-123']);

    expect($gate->check(null, null, 'wrong')['status'])->toBe(401);
    expect($gate->check(null, null, null)['status'])->toBe(401);
});

it('prefers basic auth when both credential types are configured', function () {
    $gate = new DocsAuthGate([
        'enabled' => true,
        'username' => 'admin',
        'password' => 'secret',
        'api_key' => 'sk-123',
    ]);

    // API key alone is not enough when basic auth is configured
    expect($gate->check(null, null, 'sk-123')['status'])->toBe(401);
    expect($gate->check('admin', 'secret', null))->toBeNull();
});
