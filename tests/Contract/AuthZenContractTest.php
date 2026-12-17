<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Contract;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, Resource, ResourceFilter, Subject, SubjectFilter};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\AuthZen\Requests\{
    ActionSearchRequest,
    ConfigurationRequest,
    EvaluationRequest,
    EvaluationsRequest,
    ResourceSearchRequest,
    SubjectSearchRequest,
};
use OpenFGA\AuthZen\Responses\{
    ActionSearchResponse,
    ConfigurationResponse,
    EvaluationResponse,
    EvaluationsResponse,
    ResourceSearchResponse,
    SubjectSearchResponse,
};
use OpenFGA\Requests\RequestInterface;
use RuntimeException;

use function dirname;
use function is_array;
use function is_string;

describe('AuthZEN OpenAPI contract', function (): void {
    beforeEach(function (): void {
        $specPath = dirname(__DIR__) . '/Support/openfga.openapi.swagger.json';
        $specContent = file_get_contents($specPath);

        if (false === $specContent) {
            throw new RuntimeException("Could not read OpenAPI spec file at {$specPath}");
        }

        $this->spec = json_decode($specContent, true);

        $subject = new Subject('user', 'anne', ['department' => 'sales']);
        $action = new Action('viewer', ['scope' => 'read']);
        $resource = new Resource('document', 'roadmap', ['owner' => 'bob']);
        $context = (object) ['ip' => '10.0.0.1'];

        $this->requests = [
            '/stores/{store_id}/access/v1/evaluation' => new EvaluationRequest(
                'store-1',
                $subject,
                $action,
                $resource,
                $context,
                'model-1',
            ),
            '/stores/{store_id}/access/v1/evaluations' => new EvaluationsRequest(
                'store-1',
                new EvaluationItems(
                    new EvaluationItem($subject, $action, $resource, $context),
                    new EvaluationItem,
                ),
                $subject,
                $action,
                $resource,
                $context,
                EvaluationsSemantic::DENY_ON_FIRST_DENY,
                'model-1',
            ),
            '/stores/{store_id}/access/v1/search/subject' => new SubjectSearchRequest(
                'store-1',
                $resource,
                $action,
                new SubjectFilter('user', 'anne', ['department' => 'sales']),
                $context,
                'token-1',
                50,
                'model-1',
            ),
            '/stores/{store_id}/access/v1/search/resource' => new ResourceSearchRequest(
                'store-1',
                $subject,
                $action,
                new ResourceFilter('document', 'roadmap', ['owner' => 'bob']),
                $context,
                'token-1',
                50,
                'model-1',
            ),
            '/stores/{store_id}/access/v1/search/action' => new ActionSearchRequest(
                'store-1',
                $subject,
                $resource,
                $context,
                'token-1',
                50,
                'model-1',
            ),
            '/.well-known/authzen-configuration/{store_id}' => new ConfigurationRequest('store-1'),
        ];

        $this->resolve = function (array $schema): array {
            $ref = $schema['$ref'] ?? null;

            return is_string($ref) ? $this->spec['definitions'][basename($ref)] : $schema;
        };

        $this->assertMatches = function (array $body, array $schema, string $where) use (&$assertMatches): void {
            $schema = ($this->resolve)($schema);
            $properties = $schema['properties'] ?? [];

            foreach ($schema['required'] ?? [] as $required) {
                expect($body)->toHaveKey($required, message: "{$where} is missing the required key {$required}");
            }

            foreach ($body as $key => $value) {
                expect($properties)->toHaveKey($key, message: "{$where}.{$key} is not in the spec");

                $property = ($this->resolve)($properties[$key]);

                if (! is_array($value) || ! isset($property['properties']) && ! isset($property['items'])) {
                    continue;
                }

                if (isset($property['items'])) {
                    foreach ($value as $index => $item) {
                        $assertMatches((array) $item, $property['items'], "{$where}.{$key}[{$index}]");
                    }

                    continue;
                }

                $assertMatches($value, $property, "{$where}.{$key}");
            }
        };
        $assertMatches = $this->assertMatches;
    });

    test('every AuthZEN request goes to a path and method the spec defines', function (): void {
        foreach ($this->requests as $path => $request) {
            expect($request)->toBeInstanceOf(RequestInterface::class);

            $context = $request->getRequest(new Psr17Factory);
            $operations = $this->spec['paths'][$path] ?? null;

            expect($operations)->not->toBeNull("The spec has no path {$path}");
            expect($operations)->toHaveKey(strtolower($context->getMethod()->value));
            expect($context->getUrl())->toBe(str_replace('{store_id}', 'store-1', $path));
        }
    });

    test('every AuthZEN request body has only keys the spec defines and every key it requires', function (): void {
        foreach ($this->requests as $path => $request) {
            $operation = $this->spec['paths'][$path]['post'] ?? null;
            $body = $request->getRequest(new Psr17Factory)->getBody();

            if (null === $operation) {
                expect($body)->toBeNull("{$path} has no body in the spec but the request sends one");

                continue;
            }

            $parameters = array_values(array_filter(
                $operation['parameters'],
                static fn (array $parameter): bool => 'body' === $parameter['in'],
            ));

            expect($parameters)->toHaveCount(1);
            expect($body)->not->toBeNull();

            $decoded = json_decode((string) $body, true);

            expect($decoded)->toBeArray();

            ($this->assertMatches)($decoded, $parameters[0]['schema'], $path);
        }
    });

    test('every AuthZEN response reads the properties the spec defines', function (): void {
        $responses = [
            '/stores/{store_id}/access/v1/evaluation' => EvaluationResponse::class,
            '/stores/{store_id}/access/v1/evaluations' => EvaluationsResponse::class,
            '/stores/{store_id}/access/v1/search/subject' => SubjectSearchResponse::class,
            '/stores/{store_id}/access/v1/search/resource' => ResourceSearchResponse::class,
            '/stores/{store_id}/access/v1/search/action' => ActionSearchResponse::class,
            '/.well-known/authzen-configuration/{store_id}' => ConfigurationResponse::class,
        ];

        foreach ($responses as $path => $class) {
            $operation = $this->spec['paths'][$path]['post'] ?? $this->spec['paths'][$path]['get'];
            $definition = ($this->resolve)($operation['responses']['200']['schema']);

            $specProperties = array_keys($definition['properties']);
            $schemaProperties = array_keys($class::schema()->getProperties());
            sort($specProperties);
            sort($schemaProperties);

            expect($schemaProperties)->toBe($specProperties, "{$class} does not read the properties of {$path}");

            $specRequired = $definition['required'] ?? [];
            $schemaRequired = array_keys(array_filter(
                $class::schema()->getProperties(),
                static fn ($property): bool => $property->required,
            ));
            sort($specRequired);
            sort($schemaRequired);

            expect($schemaRequired)->toBe($specRequired, "{$class} does not require what {$path} requires");
        }
    });
});
