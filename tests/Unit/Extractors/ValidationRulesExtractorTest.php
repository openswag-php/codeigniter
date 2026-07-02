<?php

use OpenSwag\CodeIgniter\Extractors\ValidationRulesExtractor;
use OpenSwag\Core\ExampleGenerator;
use OpenSwag\Core\SchemaConverter;

// --- Fixtures (plain classes standing in for CI4 models/controllers) ---

class Ci4UserModel
{
    protected $validationRules = [
        'name' => 'required|string|max_length[100]',
        'email' => 'required|valid_email',
        'age' => 'required|is_natural',
        'bio' => 'permit_empty|string|min_length[10]',
        'role' => 'required|in_list[admin,editor,viewer]',
    ];
}

class Ci4FormatsModel
{
    protected $validationRules = [
        'website' => 'valid_url',
        'birthday' => 'valid_date',
        'price' => 'numeric|greater_than_equal_to[1]|less_than_equal_to[100]',
        'notes' => [
            'rules' => 'permit_empty|string',
            'label' => 'Notes',
        ],
        'tags' => ['required', 'alpha_numeric'],
    ];
}

class Ci4NoRulesModel
{
    protected $validationRules = [];
}

class Ci4PlainClass
{
    public string $name;
}

// --- supports() ---

it('supports classes with a non-empty validationRules property', function () {
    $extractor = new ValidationRulesExtractor();

    expect($extractor->supports(Ci4UserModel::class))->toBeTrue();
    expect($extractor->supports(Ci4FormatsModel::class))->toBeTrue();
});

it('does not support classes without usable validation rules', function () {
    $extractor = new ValidationRulesExtractor();

    expect($extractor->supports(Ci4NoRulesModel::class))->toBeFalse();
    expect($extractor->supports(Ci4PlainClass::class))->toBeFalse();
    expect($extractor->supports('NonExistent\\FakeClass'))->toBeFalse();
});

// --- extract() ---

it('maps rule types to OpenAPI types', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4UserModel::class);

    expect($schema['type'])->toBe('object');
    expect($schema['properties']['name']['type'])->toBe('string');
    expect($schema['properties']['age']['type'])->toBe('integer');
    expect($schema['properties']['email']['type'])->toBe('string');
});

it('marks required fields', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4UserModel::class);

    expect($schema['required'])->toContain('name');
    expect($schema['required'])->toContain('email');
    expect($schema['required'])->toContain('age');
    expect($schema['required'])->toContain('role');
    expect($schema['required'])->not->toContain('bio');
});

it('marks permit_empty fields as nullable', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4UserModel::class);

    expect($schema['properties']['bio']['nullable'])->toBeTrue();
    expect($schema['properties']['name'])->not->toHaveKey('nullable');
});

it('maps format rules to OpenAPI formats', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4FormatsModel::class);

    expect($schema['properties']['website']['format'])->toBe('uri');
    expect($schema['properties']['birthday']['format'])->toBe('date');
});

it('maps valid_email to email format', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4UserModel::class);

    expect($schema['properties']['email']['format'])->toBe('email');
});

it('extracts enum values from in_list rules', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4UserModel::class);

    expect($schema['properties']['role']['enum'])->toBe(['admin', 'editor', 'viewer']);
});

it('maps length rules to minLength/maxLength', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4UserModel::class);

    expect($schema['properties']['name']['maxLength'])->toBe(100);
    expect($schema['properties']['bio']['minLength'])->toBe(10);
});

it('maps range rules to minimum/maximum', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4FormatsModel::class);

    expect($schema['properties']['price']['type'])->toBe('number');
    expect($schema['properties']['price']['minimum'])->toBe(1);
    expect($schema['properties']['price']['maximum'])->toBe(100);
});

it('handles the rules/label array shape and rule lists', function () {
    $schema = (new ValidationRulesExtractor())->extract(Ci4FormatsModel::class);

    expect($schema['properties']['notes']['type'])->toBe('string');
    expect($schema['properties']['notes']['nullable'])->toBeTrue();
    expect($schema['properties']['tags']['type'])->toBe('string');
    expect($schema['required'])->toContain('tags');
});

it('adds examples when wired with an example generator', function () {
    $extractor = new ValidationRulesExtractor(new ExampleGenerator());
    $schema = $extractor->extract(Ci4UserModel::class);

    expect($schema['properties']['email']['example'])->toBe('user@example.com');
    expect($schema['properties']['name']['example'])->toBe('John Doe');
});

// --- SchemaConverter integration ---

it('routes validation-rule classes through the extractor chain, plain classes to reflection', function () {
    $converter = new SchemaConverter();
    $converter->addExtractor(new ValidationRulesExtractor());

    $model = $converter->convert(Ci4UserModel::class);
    $plain = $converter->convert(Ci4PlainClass::class);

    expect($model['properties']['role']['enum'])->toBe(['admin', 'editor', 'viewer']);
    expect($plain['properties']['name'])->toBe(['type' => 'string']);
});
