<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use OpenSwag\Core\VersionDiffer;

class DiffCommand extends BaseCommand
{
    protected $group = 'OpenSwag';
    protected $name = 'openswag:diff';
    protected $description = 'Compare two OpenAPI spec files and output diff summary, breaking changes, and migration guide';
    protected $usage = 'openswag:diff <old> <new> [--format text|json]';
    protected $arguments = [
        'old' => 'Path to old spec file',
        'new' => 'Path to new spec file',
    ];
    protected $options = [
        '--format' => 'Output format (text or json)',
    ];

    public function run(array $params)
    {
        try {
            $oldPath = $params[0] ?? null;
            $newPath = $params[1] ?? null;

            if ($oldPath === null || $newPath === null) {
                CLI::error('Usage: ' . $this->usage);

                return 1;
            }

            $differ = new VersionDiffer();
            $result = $differ->compareFiles($oldPath, $newPath);

            $format = $params['format'] ?? CLI::getOption('format') ?? 'text';

            if ($format === 'json') {
                CLI::write($result->toJson());

                return 0;
            }

            $summary = $result->summary;
            CLI::write('Diff Summary:', 'green');
            CLI::write("  Added endpoints:    {$summary->addedEndpoints}");
            CLI::write("  Removed endpoints:  {$summary->removedEndpoints}");
            CLI::write("  Modified endpoints: {$summary->modifiedEndpoints}");
            CLI::write("  Breaking changes:   {$summary->breakingChanges}");

            if ($result->hasBreakingChanges()) {
                CLI::newLine();
                CLI::write('Breaking Changes:', 'yellow');
                foreach ($result->breaking as $bc) {
                    CLI::write("  - [{$bc->method} {$bc->path}] {$bc->reason}");
                }

                CLI::newLine();
                CLI::write('Migration Guide:', 'green');
                CLI::write($result->toMarkdown());
            }

            return 0;
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());

            return 1;
        }
    }
}
