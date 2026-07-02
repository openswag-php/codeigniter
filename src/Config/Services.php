<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Config;

use CodeIgniter\Config\BaseService;
use OpenSwag\CodeIgniter\Extractors\ValidationRulesExtractor;
use OpenSwag\CodeIgniter\Providers\CodeIgniterRouteProvider;
use OpenSwag\Core\ExampleGenerator;
use OpenSwag\Core\ScalarRenderer;
use OpenSwag\Core\SchemaConverter;
use OpenSwag\Core\SpecGenerator;

/**
 * Auto-discovered CI4 services: service('openswag'), service('openswagRenderer'),
 * service('openswagConverter').
 */
class Services extends BaseService
{
    public static function openswag(bool $getShared = true): SpecGenerator
    {
        if ($getShared) {
            return static::getSharedInstance('openswag');
        }

        $config = config(OpenSwag::class);
        $converter = static::openswagConverter();

        $generator = new SpecGenerator(ConfigTransformer::toArray($config));
        $generator->setSchemaRegistry($converter->getRegistry());
        $generator->setRouteProvider(
            CodeIgniterRouteProvider::fromRouteCollection(
                static::routes(),
                new \OpenSwag\Core\AttributeReader($converter),
            ),
        );

        return $generator;
    }

    public static function openswagRenderer(bool $getShared = true): ScalarRenderer
    {
        if ($getShared) {
            return static::getSharedInstance('openswagRenderer');
        }

        return new ScalarRenderer(config(OpenSwag::class)->ui ?? []);
    }

    public static function openswagConverter(bool $getShared = true): SchemaConverter
    {
        if ($getShared) {
            return static::getSharedInstance('openswagConverter');
        }

        $exampleGenerator = new ExampleGenerator(config(OpenSwag::class)->examples ?? []);

        $converter = new SchemaConverter();
        $converter->addExtractor(new ValidationRulesExtractor($exampleGenerator));
        $converter->setExampleGenerator($exampleGenerator);

        return $converter;
    }
}
