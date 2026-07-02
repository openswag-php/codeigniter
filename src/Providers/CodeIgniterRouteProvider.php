<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Providers;

use OpenSwag\Core\AttributeReader;
use OpenSwag\Core\Contracts\RouteProviderInterface;
use OpenSwag\Core\Models\Endpoint;
use OpenSwag\Core\Models\Parameter;
use ReflectionMethod;

/**
 * Produces Endpoint objects from CodeIgniter 4 route maps.
 *
 * Construct it from raw verb maps (fully unit-testable) or via
 * fromRouteCollection() inside a booted CI4 app. CI4 stores route paths with
 * placeholders already compiled to regex groups — e.g. `users/(:num)` becomes
 * `users/([0-9]+)` — so groups are converted back to `{name}` placeholders,
 * named after the controller method's parameters where possible.
 */
class CodeIgniterRouteProvider implements RouteProviderInterface
{
    private const VERBS = ['get', 'post', 'put', 'patch', 'delete', 'options'];

    /**
     * Compiled CI4 placeholder regexes mapped to OpenAPI parameter types.
     */
    private const PLACEHOLDER_TYPES = [
        '([0-9]+)' => 'integer',        // (:num)
        '([^/]+)' => 'string',          // (:segment)
        '(.*)' => 'string',             // (:any)
        '([a-zA-Z]+)' => 'string',      // (:alpha)
        '([a-zA-Z0-9]+)' => 'string',   // (:alphanum)
        '([0-9a-f]{32})' => 'string',   // (:hash)
    ];

    /**
     * @param array<string, array<string, mixed>> $routesByVerb Map of verb => [path => handler]
     */
    public function __construct(
        private array $routesByVerb,
        private AttributeReader $reader = new AttributeReader(),
    ) {
    }

    /**
     * Build a provider from a CI4 RouteCollection (inside a booted app):
     *
     *   CodeIgniterRouteProvider::fromRouteCollection(service('routes'))
     *
     * @param object $routes A \CodeIgniter\Router\RouteCollectionInterface
     */
    public static function fromRouteCollection(object $routes, ?AttributeReader $reader = null): self
    {
        $map = [];

        foreach (self::VERBS as $verb) {
            $map[$verb] = $routes->getRoutes($verb);
        }

        return new self($map, $reader ?? new AttributeReader());
    }

    /**
     * @return Endpoint[]
     */
    public function discover(): array
    {
        $endpoints = [];

        foreach ($this->routesByVerb as $verb => $routes) {
            foreach ($routes as $rawPath => $handler) {
                $controllerAction = $this->getControllerAction($handler);

                if ($controllerAction === null) {
                    continue;
                }

                [$controllerClass, $methodName] = $controllerAction;

                if ($this->shouldSkip($controllerClass)) {
                    continue;
                }

                if (!class_exists($controllerClass) || !method_exists($controllerClass, $methodName)) {
                    continue;
                }

                $reflectionMethod = new ReflectionMethod($controllerClass, $methodName);
                $metadata = $this->reader->readMethod($reflectionMethod);

                [$path, $pathParameters] = $this->normalizePath((string) $rawPath, $reflectionMethod);

                $endpoints[] = new Endpoint(
                    method: strtoupper((string) $verb),
                    path: $path,
                    summary: $metadata->summary,
                    description: $metadata->description,
                    tags: $metadata->tags,
                    parameters: $this->mergeParameters($pathParameters, $metadata->parameters),
                    requestBody: $metadata->requestBody,
                    responses: $metadata->responses,
                    security: $metadata->security,
                    deprecated: $metadata->deprecated,
                );
            }
        }

        return $endpoints;
    }

    /**
     * Skip OpenSwag's own docs controller.
     */
    private function shouldSkip(string $controllerClass): bool
    {
        return str_starts_with(ltrim($controllerClass, '\\'), 'OpenSwag\\CodeIgniter\\Controllers\\');
    }

    /**
     * Parse a CI4 route handler into [class, method].
     * Supports "\App\Controllers\Users::show/$1" strings; closures and
     * other handler shapes are skipped.
     *
     * @return array{0: string, 1: string}|null
     */
    private function getControllerAction(mixed $handler): ?array
    {
        if (!is_string($handler) || !str_contains($handler, '::')) {
            return null;
        }

        [$class, $method] = explode('::', $handler, 2);

        // Strip back-reference args: "show/$1/$2" → "show"
        $method = explode('/', $method, 2)[0];

        $class = ltrim($class, '\\');

        if ($class === '' || $method === '') {
            return null;
        }

        return [$class, $method];
    }

    /**
     * Convert compiled regex groups back into {name} placeholders and collect
     * the matching path parameters. Names come from the controller method's
     * parameter list, falling back to param1, param2, …
     *
     * @return array{0: string, 1: Parameter[]}
     */
    private function normalizePath(string $rawPath, ReflectionMethod $method): array
    {
        $methodParams = $method->getParameters();
        $parameters = [];
        $index = 0;

        $path = preg_replace_callback(
            '/\((?:[^()]|\([^()]*\))*\)/',
            function (array $matches) use (&$index, &$parameters, $methodParams): string {
                $group = $matches[0];
                $name = isset($methodParams[$index])
                    ? $methodParams[$index]->getName()
                    : 'param' . ($index + 1);

                $parameters[] = new Parameter(
                    name: $name,
                    in: 'path',
                    required: true,
                    schema: ['type' => self::PLACEHOLDER_TYPES[$group] ?? 'string'],
                );

                $index++;

                return '{' . $name . '}';
            },
            $rawPath,
        );

        return ['/' . ltrim($path, '/'), $parameters];
    }

    /**
     * Merge auto-detected path parameters with attribute-declared parameters.
     * Attribute-declared parameters take precedence over auto-detected ones.
     *
     * @param Parameter[] $pathParameters
     * @param Parameter[] $attributeParameters
     * @return Parameter[]
     */
    private function mergeParameters(array $pathParameters, array $attributeParameters): array
    {
        $merged = [];
        $attributeNames = [];

        foreach ($attributeParameters as $param) {
            $attributeNames[$param->name . ':' . $param->in] = true;
            $merged[] = $param;
        }

        foreach ($pathParameters as $param) {
            if (!isset($attributeNames[$param->name . ':' . $param->in])) {
                $merged[] = $param;
            }
        }

        return $merged;
    }
}
