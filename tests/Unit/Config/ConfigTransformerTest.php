<?php

use OpenSwag\CodeIgniter\Config\ConfigTransformer;
use OpenSwag\Core\SpecGenerator;

function ci4ConfigFixture(): object
{
    return new class {
        public string $routePrefix = 'api/docs';
        public array $info = ['title' => 'CI4 API', 'version' => '2.0.0'];
        public array $servers = [['url' => 'https://api.example.com']];
        public array $tags = [['name' => 'Users']];
        public array $ui = ['theme' => 'green'];
        public array $docsAuth = ['enabled' => true, 'username' => 'admin', 'password' => 'x'];
        public array $gateway = ['enabled' => false];
        public array $examples = ['templates' => ['email' => 'ci4@example.com']];
    };
}

it('maps camelCase config properties to the snake_case core config', function () {
    $config = ConfigTransformer::toArray(ci4ConfigFixture());

    expect($config['info']['title'])->toBe('CI4 API');
    expect($config['servers'])->toHaveCount(1);
    expect($config['tags'][0]['name'])->toBe('Users');
    expect($config['ui']['theme'])->toBe('green');
    expect($config['docs_auth']['enabled'])->toBeTrue();
    expect($config['gateway']['enabled'])->toBeFalse();
    expect($config['examples']['templates']['email'])->toBe('ci4@example.com');
});

it('defaults missing properties to empty arrays', function () {
    $config = ConfigTransformer::toArray(new stdClass());

    expect($config)->toBe([
        'info' => [],
        'servers' => [],
        'tags' => [],
        'ui' => [],
        'docs_auth' => [],
        'gateway' => [],
        'examples' => [],
    ]);
});

it('produces a config the core SpecGenerator understands', function () {
    $generator = new SpecGenerator(ConfigTransformer::toArray(ci4ConfigFixture()));

    $spec = $generator->buildSpec();

    expect($spec['info']['title'])->toBe('CI4 API');
    expect($spec['info']['version'])->toBe('2.0.0');
    expect($spec['servers'][0]['url'])->toBe('https://api.example.com');
    expect($spec['tags'][0]['name'])->toBe('Users');
});
