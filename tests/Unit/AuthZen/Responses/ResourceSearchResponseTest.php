<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Responses;

use OpenFGA\AuthZen\Models\Collections\Resources;
use OpenFGA\AuthZen\Models\{Page, Resource};
use OpenFGA\AuthZen\Responses\{ResourceSearchResponse, ResourceSearchResponseInterface};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

describe('ResourceSearchResponse', function (): void {
    beforeEach(function (): void {
        $this->request = $this->createMock(RequestInterface::class);
        $this->results = '[{"type":"document","id":"roadmap"},'
            . '{"type":"document","id":"budget","properties":{"owner":"anne"}}]';
    });

    test('implements ResourceSearchResponseInterface', function (): void {
        $response = new ResourceSearchResponse(new Resources);

        expect($response)->toBeInstanceOf(ResourceSearchResponseInterface::class);
    });

    test('returns the results and page it was given', function (): void {
        $results = new Resources(new Resource('document', 'roadmap'));
        $page = new Page('token-2', 1, 2);
        $response = new ResourceSearchResponse($results, $page);

        expect($response->getResults())->toBe($results);
        expect($response->getPage())->toBe($page);
    });

    test('decodes the results and the page', function (): void {
        $http = new SimpleResponse(
            200,
            '{"results":' . $this->results . ',"page":{"next_token":"token-2","count":2,"total":5}}',
        );

        $response = ResourceSearchResponse::fromResponse($http, $this->request, new SchemaValidator);
        $results = $response->getResults();

        expect($response)->toBeInstanceOf(ResourceSearchResponseInterface::class);
        expect($results)->toHaveCount(2);
        expect($results->get(0)?->getType())->toBe('document');
        expect($results->get(0)?->getId())->toBe('roadmap');
        expect($results->get(1)?->getId())->toBe('budget');
        expect($results->get(1)?->getProperties())->toBe(['owner' => 'anne']);
        expect($response->getPage()?->getNextToken())->toBe('token-2');
        expect($response->getPage()?->getCount())->toBe(2);
        expect($response->getPage()?->getTotal())->toBe(5);
        expect($response->getPage()?->hasMore())->toBeTrue();
    });

    test('decodes page counts the server sends as strings', function (): void {
        $response = ResourceSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":[],"page":{"next_token":"","count":"0","total":"12"}}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getPage()?->getCount())->toBe(0);
        expect($response->getPage()?->getTotal())->toBe(12);
    });

    test('reads an empty next token as the last page', function (): void {
        $response = ResourceSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":' . $this->results . ',"page":{"next_token":"","count":2,"total":2}}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getPage()?->getNextToken())->toBe('');
        expect($response->getPage()?->hasMore())->toBeFalse();
    });

    test('decodes a response without a page', function (): void {
        $response = ResourceSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":' . $this->results . '}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getResults())->toHaveCount(2);
        expect($response->getPage())->toBeNull();
    });

    test('decodes a null page as no page', function (): void {
        $response = ResourceSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":[],"page":null}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getPage())->toBeNull();
    });

    test('decodes a response without results as no results', function (): void {
        $response = ResourceSearchResponse::fromResponse(
            new SimpleResponse(200, '{}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getResults())->toBeInstanceOf(Resources::class);
        expect($response->getResults())->toHaveCount(0);
        expect($response->getPage())->toBeNull();
    });

    test('fails with an undefined endpoint error when AuthZEN is not enabled', function (): void {
        $http = new SimpleResponse(404, '{"code":"undefined_endpoint","message":"Not Found"}');

        try {
            ResourceSearchResponse::fromResponse($http, $this->request, new SchemaValidator);
            $this->fail('Expected a network error');
        } catch (NetworkException $exception) {
            expect($exception->kind())->toBe(NetworkError::UndefinedEndpoint);
        }
    });
});
