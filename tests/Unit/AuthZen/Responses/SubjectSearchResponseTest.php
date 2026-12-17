<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Responses;

use OpenFGA\AuthZen\Models\Collections\Subjects;
use OpenFGA\AuthZen\Models\{Page, Subject};
use OpenFGA\AuthZen\Responses\{SubjectSearchResponse, SubjectSearchResponseInterface};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

describe('SubjectSearchResponse', function (): void {
    beforeEach(function (): void {
        $this->request = $this->createStub(RequestInterface::class);
        $this->results = '[{"type":"user","id":"anne"},'
            . '{"type":"user","id":"carl","properties":{"department":"sales"}}]';
    });

    test('implements SubjectSearchResponseInterface', function (): void {
        $response = new SubjectSearchResponse(new Subjects);

        expect($response)->toBeInstanceOf(SubjectSearchResponseInterface::class);
    });

    test('returns the results and page it was given', function (): void {
        $results = new Subjects(new Subject('user', 'anne'));
        $page = new Page('token-2', 1, 2);
        $response = new SubjectSearchResponse($results, $page);

        expect($response->getResults())->toBe($results);
        expect($response->getPage())->toBe($page);
    });

    test('decodes the results and the page', function (): void {
        $http = new SimpleResponse(
            200,
            '{"results":' . $this->results . ',"page":{"next_token":"token-2","count":2,"total":5}}',
        );

        $response = SubjectSearchResponse::fromResponse($http, $this->request, new SchemaValidator);
        $results = $response->getResults();

        expect($response)->toBeInstanceOf(SubjectSearchResponseInterface::class);
        expect($results)->toHaveCount(2);
        expect($results->get(0)?->getType())->toBe('user');
        expect($results->get(0)?->getId())->toBe('anne');
        expect($results->get(1)?->getId())->toBe('carl');
        expect($results->get(1)?->getProperties())->toBe(['department' => 'sales']);
        expect($response->getPage()?->getNextToken())->toBe('token-2');
        expect($response->getPage()?->getCount())->toBe(2);
        expect($response->getPage()?->getTotal())->toBe(5);
        expect($response->getPage()?->hasMore())->toBeTrue();
    });

    test('decodes page counts the server sends as strings', function (): void {
        $response = SubjectSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":[],"page":{"next_token":"","count":"0","total":"12"}}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getPage()?->getCount())->toBe(0);
        expect($response->getPage()?->getTotal())->toBe(12);
    });

    test('reads an empty next token as the last page', function (): void {
        $response = SubjectSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":' . $this->results . ',"page":{"next_token":"","count":2,"total":2}}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getPage()?->getNextToken())->toBe('');
        expect($response->getPage()?->hasMore())->toBeFalse();
    });

    test('decodes a response without a page', function (): void {
        $response = SubjectSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":' . $this->results . '}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getResults())->toHaveCount(2);
        expect($response->getPage())->toBeNull();
    });

    test('decodes a null page as no page', function (): void {
        $response = SubjectSearchResponse::fromResponse(
            new SimpleResponse(200, '{"results":[],"page":null}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getPage())->toBeNull();
    });

    test('decodes a response without results as no results', function (): void {
        $response = SubjectSearchResponse::fromResponse(
            new SimpleResponse(200, '{}'),
            $this->request,
            new SchemaValidator,
        );

        expect($response->getResults())->toBeInstanceOf(Subjects::class);
        expect($response->getResults())->toHaveCount(0);
        expect($response->getPage())->toBeNull();
    });

    test('fails with an undefined endpoint error when AuthZEN is not enabled', function (): void {
        $http = new SimpleResponse(404, '{"code":"undefined_endpoint","message":"Not Found"}');

        try {
            SubjectSearchResponse::fromResponse($http, $this->request, new SchemaValidator);
            $this->fail('Expected a network error');
        } catch (NetworkException $exception) {
            expect($exception->kind())->toBe(NetworkError::UndefinedEndpoint);
        }
    });
});
