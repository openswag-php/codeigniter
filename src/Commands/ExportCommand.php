<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use OpenSwag\Core\SpecGenerator;

class ExportCommand extends BaseCommand
{
    protected $group = 'OpenSwag';
    protected $name = 'openswag:export';
    protected $description = 'Export the current OpenAPI spec to a file';
    protected $usage = 'openswag:export [--output path]';
    protected $options = [
        '--output' => 'Output file path (default: openapi.json)',
    ];

    public function run(array $params)
    {
        try {
            /** @var SpecGenerator $generator */
            $generator = service('openswag');
            $generator->discoverRoutes();

            $json = $generator->specJson(true);

            $output = $params['output'] ?? CLI::getOption('output') ?? 'openapi.json';

            $dir = dirname($output);
            if ($dir && $dir !== '.' && !is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($output, $json);
            CLI::write("OpenAPI spec exported to {$output}", 'green');

            return 0;
        } catch (\Throwable $e) {
            CLI::error('Failed to export OpenAPI spec: ' . $e->getMessage());

            return 1;
        }
    }
}
