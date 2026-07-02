<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Config;

/**
 * Maps the CI4 OpenSwag config object (camelCase public properties, as CI4
 * convention dictates) onto the snake_case config array the core expects.
 */
final class ConfigTransformer
{
    public static function toArray(object $config): array
    {
        return [
            'info' => $config->info ?? [],
            'servers' => $config->servers ?? [],
            'tags' => $config->tags ?? [],
            'ui' => $config->ui ?? [],
            'docs_auth' => $config->docsAuth ?? [],
            'gateway' => $config->gateway ?? [],
            'examples' => $config->examples ?? [],
        ];
    }
}
