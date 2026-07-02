<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * OpenSwag configuration. Override in the app by creating
 * app/Config/OpenSwag.php extending this class.
 */
class OpenSwag extends BaseConfig
{
    /**
     * URI prefix the docs routes are registered under.
     */
    public string $routePrefix = 'api/docs';

    public array $info = [
        'title' => 'API Documentation',
        'version' => '1.0.0',
        'description' => '',
        'contact' => ['name' => '', 'url' => '', 'email' => ''],
        'license' => ['name' => '', 'url' => ''],
    ];

    public array $servers = [];

    public array $tags = [];

    public array $ui = [
        'theme' => 'purple',            // purple | blue | green | light
        'dark_mode' => true,
        'layout' => 'modern',           // modern | classic
        'show_sidebar' => true,
        'sidebar_search' => true,
        'tag_grouping' => true,
        'collapsible_schemas' => true,
        'custom_css' => '',
    ];

    public array $docsAuth = [
        'enabled' => false,
        'username' => '',
        'password' => '',
        'api_key' => '',
        'realm' => 'API Documentation',
    ];

    public array $gateway = [
        'enabled' => false,
        'services' => [],
        'cache_ttl' => 300,
        'health_check_timeout' => 5,
    ];

    public array $examples = [
        'templates' => [],
    ];
}
