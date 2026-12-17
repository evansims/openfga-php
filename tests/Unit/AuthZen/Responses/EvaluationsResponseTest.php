<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Responses;

use OpenFGA\AuthZen\Models\Collections\EvaluationResults;
use OpenFGA\AuthZen\Models\EvaluationResult;
use OpenFGA\AuthZen\Responses\{EvaluationsResponse, EvaluationsResponseInterface};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

describe('EvaluationsResponse', function (): void {
    beforeEach(function (): void {
        $this->request = $this->createStub(RequestInterface::class);
    });

    test('implements EvaluationsResponseInterface', function (): void {
        expect(new EvaluationsResponse(new EvaluationResults))->toBeInstanceOf(EvaluationsResponseInterface::class);
    });

    test('returns the results it was given', function (): void {
        $results = new EvaluationResults(new EvaluationResult(true));

        expect((new EvaluationsResponse($results))->getEvaluations())->toBe($results);
    });

    test('decodes the results in the order the server sent them', function (): void {
        $http = new SimpleResponse(
            200,
            '{"evaluations":[{"decision":true},{"decision":false,"context":{"reason":"not a viewer"}},'
            . '{"decision":true,"context":{}}]}',
        );

        $response = EvaluationsResponse::fromResponse($http, $this->request, new SchemaValidator);
        $evaluations = $response->getEvaluations();

        expect($response)->toBeInstanceOf(EvaluationsResponseInterface::class);
        expect($evaluations)->toHaveCount(3);
        expect($evaluations->get(0)?->getDecision())->toBeTrue();
        expect($evaluations->get(0)?->getContext())->toBeNull();
        expect($evaluations->get(1)?->getDecision())->toBeFalse();
        expect($evaluations->get(1)?->getContext())->toBe(['reason' => 'not a viewer']);
        expect($evaluations->get(2)?->getDecision())->toBeTrue();
        expect($evaluations->get(2)?->getContext())->toBe([]);
    });

    test('decodes fewer results than items when the server stops early', function (): void {
        $response = EvaluationsResponse::fromResponse(
            new SimpleResponse(200, '{"evaluations":[{"decision":false}]}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getEvaluations())->toHaveCount(1);
        expect($response->getEvaluations()->get(0)?->getDecision())->toBeFalse();
    });

    test('decodes a response without evaluations as no results', function (): void {
        $response = EvaluationsResponse::fromResponse(
            new SimpleResponse(200, '{}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getEvaluations())->toBeInstanceOf(EvaluationResults::class);
        expect($response->getEvaluations())->toHaveCount(0);
    });

    test('fails with an undefined endpoint error when AuthZEN is not enabled', function (): void {
        $http = new SimpleResponse(404, '{"code":"undefined_endpoint","message":"Not Found"}');

        try {
            EvaluationsResponse::fromResponse($http, $this->request, new SchemaValidator);
            $this->fail('Expected a network error');
        } catch (NetworkException $exception) {
            expect($exception->kind())->toBe(NetworkError::UndefinedEndpoint);
        }
    });
});
