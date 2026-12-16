<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Models\AuthorizationModelInterface;

describe('A conditional model built from SDK objects', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'conditional-model-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $this->sent = [
            'in_region' => [
                'expression' => 'region in allowed',
                'parameters' => [
                    'allowed' => ['TYPE_NAME_LIST', ['TYPE_NAME_STRING']],
                    'region' => ['TYPE_NAME_STRING', []],
                ],
            ],
            'non_expired_grant' => [
                'expression' => 'current_time < grant_time + grant_duration',
                'parameters' => [
                    'current_time' => ['TYPE_NAME_TIMESTAMP', []],
                    'grant_duration' => ['TYPE_NAME_DURATION', []],
                    'grant_time' => ['TYPE_NAME_TIMESTAMP', []],
                ],
            ],
            'in_allowed_ip_range' => [
                'expression' => 'user_ip.in_cidr(cidr)',
                'parameters' => [
                    'cidr' => ['TYPE_NAME_STRING', []],
                    'user_ip' => ['TYPE_NAME_IPADDRESS', []],
                ],
            ],
        ];

        $this->describeConditions = static function (AuthorizationModelInterface $model): array {
            $described = [];

            foreach ($model->getConditions() ?? [] as $condition) {
                $parameters = [];

                foreach ($condition->getParameters() ?? [] as $name => $parameter) {
                    $genericTypes = [];

                    foreach ($parameter->getGenericTypes() ?? [] as $genericType) {
                        $genericTypes[] = $genericType->getTypeName()->value;
                    }

                    $parameters[$name] = [$parameter->getTypeName()->value, $genericTypes];
                }

                ksort($parameters);

                $described[$condition->getName()] = [
                    'expression' => $condition->getExpression(),
                    'parameters' => $parameters,
                ];
            }

            return $described;
        };
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('a model with conditions built from SDK objects is created', function (): void {
        $modelId = createConditionalModel($this->client, $this->storeId);

        expect($modelId)->toBeString()->not->toBeEmpty();
    });

    test('getAuthorizationModel() reads it back with the same conditions', function (): void {
        $modelId = createConditionalModel($this->client, $this->storeId);

        $model = $this->client->getAuthorizationModel(store: $this->storeId, model: $modelId)
            ->rethrow()
            ->unwrap()
            ->getModel();

        $described = ($this->describeConditions)($model);
        ksort($described);
        $sent = $this->sent;
        ksort($sent);

        expect($model->getConditions())->toHaveCount(3);
        expect($described)->toBe($sent);

        $viewerConditions = [];

        foreach ($model->getTypeDefinitions() as $typeDefinition) {
            if ('document' !== $typeDefinition->getType()) {
                continue;
            }

            $viewer = $typeDefinition->getMetadata()->getRelations()->get('viewer');

            foreach ($viewer->getDirectlyRelatedUserTypes() as $reference) {
                expect($reference->getType())->toBe('user');
                $viewerConditions[] = $reference->getCondition();
            }
        }

        sort($viewerConditions);

        expect($viewerConditions)->toBe(['in_allowed_ip_range', 'in_region', 'non_expired_grant']);
    });

    test('listAuthorizationModels() reads it', function (): void {
        $modelId = createConditionalModel($this->client, $this->storeId);

        $listed = $this->client->listAuthorizationModels(store: $this->storeId)
            ->rethrow()
            ->unwrap()
            ->getModels()
            ->first(static fn (AuthorizationModelInterface $model): bool => $model->getId() === $modelId);

        expect($listed)->toBeInstanceOf(AuthorizationModelInterface::class);

        $names = array_keys(($this->describeConditions)($listed));
        sort($names);

        expect($names)->toBe(['in_allowed_ip_range', 'in_region', 'non_expired_grant']);
    });
});
