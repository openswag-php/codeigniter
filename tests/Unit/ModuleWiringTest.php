<?php

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Config\BaseService;
use CodeIgniter\Controller;
use CodeIgniter\Filters\FilterInterface;
use OpenSwag\CodeIgniter\Commands\DiffCommand;
use OpenSwag\CodeIgniter\Commands\ExportCommand;
use OpenSwag\CodeIgniter\Commands\GenerateCommand;
use OpenSwag\CodeIgniter\Config\OpenSwag;
use OpenSwag\CodeIgniter\Config\Registrar;
use OpenSwag\CodeIgniter\Config\Services;
use OpenSwag\CodeIgniter\Controllers\DocsController;
use OpenSwag\CodeIgniter\Filters\DocsAuthFilter;

/**
 * The controller, filter, commands, and config are thin CI4 glue that needs a
 * booted app to run; these tests pin the wiring against the framework classes.
 */

it('extends the CI4 base classes the framework expects', function () {
    expect(is_subclass_of(DocsController::class, Controller::class))->toBeTrue();
    expect(is_subclass_of(OpenSwag::class, BaseConfig::class))->toBeTrue();
    expect(is_subclass_of(Services::class, BaseService::class))->toBeTrue();
    expect(is_subclass_of(GenerateCommand::class, BaseCommand::class))->toBeTrue();
    expect(is_subclass_of(ExportCommand::class, BaseCommand::class))->toBeTrue();
    expect(is_subclass_of(DiffCommand::class, BaseCommand::class))->toBeTrue();
});

it('implements the CI4 filter interface', function () {
    expect(is_subclass_of(DocsAuthFilter::class, FilterInterface::class))->toBeTrue();
});

it('registers the openswagauth filter alias via the Registrar', function () {
    $filters = Registrar::Filters();

    expect($filters['aliases']['openswagauth'])->toBe(DocsAuthFilter::class);
});

it('declares the spark command names and group', function () {
    $defaults = (new ReflectionClass(GenerateCommand::class))->getDefaultProperties();

    expect($defaults['name'])->toBe('openswag:generate');
    expect($defaults['group'])->toBe('OpenSwag');

    $defaults = (new ReflectionClass(ExportCommand::class))->getDefaultProperties();
    expect($defaults['name'])->toBe('openswag:export');

    $defaults = (new ReflectionClass(DiffCommand::class))->getDefaultProperties();
    expect($defaults['name'])->toBe('openswag:diff');
});

it('declares config defaults matching the core config shape', function () {
    $defaults = (new ReflectionClass(OpenSwag::class))->getDefaultProperties();

    expect($defaults['routePrefix'])->toBe('api/docs');
    expect($defaults['info']['title'])->toBe('API Documentation');
    expect($defaults['ui']['theme'])->toBe('purple');
    expect($defaults['docsAuth']['enabled'])->toBeFalse();
    expect($defaults['gateway']['enabled'])->toBeFalse();
});
