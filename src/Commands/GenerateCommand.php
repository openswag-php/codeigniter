<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use OpenSwag\Core\SpecGenerator;

class GenerateCommand extends BaseCommand
{
    protected $group = 'OpenSwag';
    protected $name = 'openswag:generate';
    protected $description = 'Generate OpenAPI spec from CodeIgniter routes and attributes';
    protected $usage = 'openswag:generate [--output path] [--pretty]';
    protected $options = [
        '--output' => 'Output file path (prints to stdout when omitted)',
        '--pretty' => 'Pretty-print JSON',
    ];

    public function run(array $params)
    {
        try {
            /** @var SpecGenerator $generator */
            $generator = service('openswag');
            $generator->discoverRoutes();

            $pretty = array_key_exists('pretty', $params) || CLI::getOption('pretty') !== null;
            $json = $generator->specJson($pretty);

            $output = $params['output'] ?? CLI::getOption('output');

            if (is_string($output) && $output !== '') {
                $dir = dirname($output);
                if ($dir && $dir !== '.' && !is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                file_put_contents($output, $json);
                CLI::write("OpenAPI spec written to {$output}", 'green');
            } else {
                CLI::write($json);
            }

            return 0;
        } catch (\Throwable $e) {
            CLI::error('Failed to generate OpenAPI spec: ' . $e->getMessage());

            return 1;
        }
    }
}
