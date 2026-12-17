<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Responses;

use OpenFGA\AuthZen\Responses\{ConfigurationResponse, ConfigurationResponseInterface};
use OpenFGA\Exceptions\{NetworkError, NetworkException, SerializationException};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

describe('ConfigurationResponse', function (): void {
    beforeEach(function (): void {
        $this->request = $this->createStub(RequestInterface::class);
        $this->base = 'https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV';
    });

    test('implements ConfigurationResponseInterface', function (): void {
        $response = new ConfigurationResponse($this->base, $this->base . '/access/v1/evaluation');

        expect($response)->toBeInstanceOf(ConfigurationResponseInterface::class);
    });

    test('decodes every key the server sends', function (): void {
        $http = new SimpleResponse(200, json_encode([
            'policy_decision_point' => $this->base,
            'access_evaluation_endpoint' => $this->base . '/access/v1/evaluation',
            'access_evaluations_endpoint' => $this->base . '/access/v1/evaluations',
            'search_subject_endpoint' => $this->base . '/access/v1/search/subject',
            'search_resource_endpoint' => $this->base . '/access/v1/search/resource',
            'search_action_endpoint' => $this->base . '/access/v1/search/action',
            'capabilities' => ['urn:example:capability:one', 'urn:example:capability:two'],
            'signed_metadata' => 'eyJhbGciOiJSUzI1NiJ9.e30.signature',
        ]));

        $response = ConfigurationResponse::fromResponse($http, $this->request, new SchemaValidator);

        expect($response)->toBeInstanceOf(ConfigurationResponseInterface::class);
        expect($response->getPolicyDecisionPoint())->toBe($this->base);
        expect($response->getAccessEvaluationEndpoint())->toBe($this->base . '/access/v1/evaluation');
        expect($response->getAccessEvaluationsEndpoint())->toBe($this->base . '/access/v1/evaluations');
        expect($response->getSearchSubjectEndpoint())->toBe($this->base . '/access/v1/search/subject');
        expect($response->getSearchResourceEndpoint())->toBe($this->base . '/access/v1/search/resource');
        expect($response->getSearchActionEndpoint())->toBe($this->base . '/access/v1/search/action');
        expect($response->getCapabilities())->toBe(['urn:example:capability:one', 'urn:example:capability:two']);
        expect($response->getSignedMetadata())->toBe('eyJhbGciOiJSUzI1NiJ9.e30.signature');
    });

    test('decodes a response with only the required keys', function (): void {
        $http = new SimpleResponse(200, json_encode([
            'policy_decision_point' => $this->base,
            'access_evaluation_endpoint' => $this->base . '/access/v1/evaluation',
        ]));

        $response = ConfigurationResponse::fromResponse($http, $this->request, new SchemaValidator);

        expect($response->getPolicyDecisionPoint())->toBe($this->base);
        expect($response->getAccessEvaluationEndpoint())->toBe($this->base . '/access/v1/evaluation');
        expect($response->getAccessEvaluationsEndpoint())->toBeNull();
        expect($response->getSearchSubjectEndpoint())->toBeNull();
        expect($response->getSearchResourceEndpoint())->toBeNull();
        expect($response->getSearchActionEndpoint())->toBeNull();
        expect($response->getCapabilities())->toBe([]);
        expect($response->getSignedMetadata())->toBeNull();
    });

    test('rejects a response without the policy decision point', function (): void {
        $http = new SimpleResponse(
            200,
            json_encode(['access_evaluation_endpoint' => $this->base . '/access/v1/evaluation']),
        );

        ConfigurationResponse::fromResponse($http, $this->request, new SchemaValidator);
    })->throws(SerializationException::class);

    test('rejects a response without the access evaluation endpoint', function (): void {
        $http = new SimpleResponse(200, json_encode(['policy_decision_point' => $this->base]));

        ConfigurationResponse::fromResponse($http, $this->request, new SchemaValidator);
    })->throws(SerializationException::class);

    test('fails with an undefined endpoint error when AuthZEN is not enabled', function (): void {
        $http = new SimpleResponse(404, '{"code":"undefined_endpoint","message":"Not Found"}');

        try {
            ConfigurationResponse::fromResponse($http, $this->request, new SchemaValidator);
            $this->fail('Expected a network error');
        } catch (NetworkException $exception) {
            expect($exception->kind())->toBe(NetworkError::UndefinedEndpoint);
        }
    });
});
