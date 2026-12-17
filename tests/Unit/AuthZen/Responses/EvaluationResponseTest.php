<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Responses;

use OpenFGA\AuthZen\Responses\{EvaluationResponse, EvaluationResponseInterface};
use OpenFGA\Exceptions\{NetworkError, NetworkException, SerializationException};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

describe('EvaluationResponse', function (): void {
    beforeEach(function (): void {
        $this->request = $this->createStub(RequestInterface::class);
    });

    test('implements EvaluationResponseInterface', function (): void {
        expect(new EvaluationResponse(true))->toBeInstanceOf(EvaluationResponseInterface::class);
    });

    test('returns the decision and context it was given', function (): void {
        $response = new EvaluationResponse(true, ['id' => 'evaluation-1']);

        expect($response->getDecision())->toBeTrue();
        expect($response->getContext())->toBe(['id' => 'evaluation-1']);
    });

    test('decodes a permit with its context', function (): void {
        $http = new SimpleResponse(200, '{"decision":true,"context":{"id":"evaluation-1","reason":{"code":7}}}');

        $response = EvaluationResponse::fromResponse($http, $this->request, new SchemaValidator);

        expect($response)->toBeInstanceOf(EvaluationResponseInterface::class);
        expect($response->getDecision())->toBeTrue();
        expect($response->getContext())->toBe(['id' => 'evaluation-1', 'reason' => ['code' => 7]]);
    });

    test('decodes a denial without a context', function (): void {
        $response = EvaluationResponse::fromResponse(
            new SimpleResponse(200, '{"decision":false}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getDecision())->toBeFalse();
        expect($response->getContext())->toBeNull();
    });

    test('decodes an empty context as an empty array', function (): void {
        $response = EvaluationResponse::fromResponse(
            new SimpleResponse(200, '{"decision":true,"context":{}}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getContext())->toBe([]);
    });

    test('reads a response without a decision as a denial', function (): void {
        $response = EvaluationResponse::fromResponse(
            new SimpleResponse(200, '{}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getDecision())->toBeFalse();
    });

    test('rejects a decision that is not a boolean', function (): void {
        EvaluationResponse::fromResponse(
            new SimpleResponse(200, '{"decision":"maybe"}'),
            $this->request,
            new SchemaValidator,
        );
    })->throws(SerializationException::class);

    test('fails with an undefined endpoint error when AuthZEN is not enabled', function (): void {
        $http = new SimpleResponse(404, '{"code":"undefined_endpoint","message":"Not Found"}');

        try {
            EvaluationResponse::fromResponse($http, $this->request, new SchemaValidator);
            $this->fail('Expected a network error');
        } catch (NetworkException $exception) {
            expect($exception->kind())->toBe(NetworkError::UndefinedEndpoint);
        }
    });

    test('fails with a network error on any other non-200 status', function (): void {
        EvaluationResponse::fromResponse(
            new SimpleResponse(400, '{"code":"validation_error","message":"invalid subject"}'),
            $this->request,
            new SchemaValidator,
        );
    })->throws(NetworkException::class);
});
