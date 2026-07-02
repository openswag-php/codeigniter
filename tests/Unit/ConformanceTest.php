<?php

use OpenSwag\CodeIgniter\Providers\CodeIgniterRouteProvider;
use OpenSwag\Conformance\CanonicalRoutes;
use OpenSwag\Conformance\SpecAssertions;
use OpenSwag\Core\SpecGenerator;

/**
 * Cross-adapter conformance: the canonical routes expressed as CI4 verb maps
 * (with compiled regex placeholders, as CI4 stores them) must produce the
 * golden spec. Placeholder names come from the fixture method signatures.
 */
it('CodeIgniterRouteProvider produces the conformance golden spec', function () {
    $map = [];

    foreach (CanonicalRoutes::all() as $route) {
        $placeholderCount = preg_match_all('/\{\w+\}/', $route['path']);

        // CI4 stores paths with placeholders compiled to regex groups
        $path = ltrim((string) preg_replace('/\{\w+\}/', '([^/]+)', $route['path']), '/');

        $args = '';
        for ($i = 1; $i <= $placeholderCount; $i++) {
            $args .= '/$' . $i;
        }

        $map[strtolower($route['method'])][$path] = '\\' . $route['class'] . '::' . $route['action'] . $args;
    }

    $generator = new SpecGenerator([]);
    $generator->setRouteProvider(new CodeIgniterRouteProvider($map));
    $generator->discoverRoutes();

    SpecAssertions::assertPathsMatchGolden($generator->buildSpec());
});
