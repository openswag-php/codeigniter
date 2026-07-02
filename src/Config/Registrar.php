<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Config;

use OpenSwag\CodeIgniter\Filters\DocsAuthFilter;

/**
 * Auto-discovered by CI4: registers the docs auth filter alias.
 */
class Registrar
{
    public static function Filters(): array
    {
        return [
            'aliases' => [
                'openswagauth' => DocsAuthFilter::class,
            ],
        ];
    }
}
