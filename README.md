# openswag/codeigniter

CodeIgniter 4 module for OpenSwag — OpenAPI 3.0 documentation with an
interactive Scalar UI. Supports CI 4.4+ on PHP 8.2+.

## Install

```bash
composer require openswag/codeigniter
```

The module is auto-discovered (routes, filter alias, services, commands) as
long as Composer package discovery is enabled in `app/Config/Modules.php`
(it is by default). You immediately get:

- `GET /api/docs` — Scalar UI
- `GET /api/docs/json` — OpenAPI spec

## Configuration

Override the config by creating `app/Config/OpenSwag.php`:

```php
<?php

namespace Config;

class OpenSwag extends \OpenSwag\CodeIgniter\Config\OpenSwag
{
    public string $routePrefix = 'api/docs';

    public array $info = [
        'title' => 'My API',
        'version' => '1.0.0',
    ];

    public array $ui = [
        'theme' => 'purple',   // purple | blue | green | light
        'dark_mode' => true,
        'layout' => 'modern',  // modern | classic
    ];

    public array $docsAuth = [
        'enabled' => false,
        'username' => '',
        'password' => '',
        'api_key' => '',       // alternative: /api/docs?key=...
        'realm' => 'API Documentation',
    ];
}
```

> Note: to pick up an app-level `routePrefix` override, reference the config by
> its class in `config(\OpenSwag\CodeIgniter\Config\OpenSwag::class)` — the
> module routes file already does this, and CI4 resolves app overrides first.

## How endpoints are discovered

Routes come from the CI4 `RouteCollection`. Compiled placeholders are converted
back to named parameters — `users/(:num)` documents as `/users/{id}` (the name
comes from the controller method's parameter) with an `integer` schema.
Enrich operations with the core attributes:

```php
use OpenSwag\Core\Attributes\OpenApiOperation;
use OpenSwag\Core\Attributes\OpenApiResponse;

class Users extends BaseController
{
    #[OpenApiOperation(summary: 'Get user', tags: ['Users'])]
    #[OpenApiResponse(status: 200, description: 'User found')]
    public function show(int $id) { /* ... */ }
}
```

## Schemas from validation rules

Any class declaring a `$validationRules` array (models, controllers) converts
through `ValidationRulesExtractor` — nothing is instantiated, so models with
database dependencies are fine:

- `required` → required; `permit_empty` → nullable
- `integer` / `is_natural` → integer; `numeric` / `decimal` → number
- `valid_email` / `valid_url` / `valid_date` → formats
- `in_list[a,b,c]` → enum
- `min_length` / `max_length`, `greater_than_equal_to` / `less_than_equal_to` → bounds

Use it via the wired converter: `service('openswagConverter')->convert(UserModel::class)`.

## Spark commands

```bash
php spark openswag:generate --pretty
php spark openswag:export --output docs/openapi.json
php spark openswag:diff old.json new.json
```

## Protecting the docs

Set `docsAuth` in the config — the auto-registered `openswagauth` filter
enforces HTTP basic auth or the `?key=` API key on both docs routes and stays
inert while disabled.
