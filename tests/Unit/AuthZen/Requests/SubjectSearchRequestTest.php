<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\AuthZen\Models\{Action, Resource, SubjectFilter};
use OpenFGA\AuthZen\Requests\{SubjectSearchRequest, SubjectSearchRequestInterface};
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Network\RequestMethod;
use OpenFGA\Translation\Translator;

describe('SubjectSearchRequest', function (): void {
    beforeEach(function (): void {
        $this->streamFactory = new Psr17Factory;
        $this->resource = new Resource('document', 'roadmap');
        $this->action = new Action('viewer');
        $this->subject = new SubjectFilter('user');
        $this->body = '"resource":{"type":"document","id":"roadmap"},'
            . '"action":{"name":"viewer"},"subject":{"type":"user"}';
    });

    test('implements SubjectSearchRequestInterface', function (): void {
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
        );

        expect($request)->toBeInstanceOf(SubjectSearchRequestInterface::class);
    });

    test('returns what it was given', function (): void {
        $context = (object) ['ip' => '10.0.0.1'];
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
            $context,
            'token-1',
            25,
            'model-1',
        );

        expect($request->getStore())->toBe('store-1');
        expect($request->getResource())->toBe($this->resource);
        expect($request->getAction())->toBe($this->action);
        expect($request->getSubject())->toBe($this->subject);
        expect($request->getContext())->toBe($context);
        expect($request->getPageToken())->toBe('token-1');
        expect($request->getPageLimit())->toBe(25);
        expect($request->getModel())->toBe('model-1');
    });

    test('has no context, page or model unless they are given', function (): void {
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
        );

        expect($request->getContext())->toBeNull();
        expect($request->getPageToken())->toBeNull();
        expect($request->getPageLimit())->toBeNull();
        expect($request->getModel())->toBeNull();
    });

    test('posts to the subject search endpoint without a page', function (): void {
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/store-1/access/v1/search/subject');
        expect((string) $context->getBody())->toBe('{' . $this->body . '}');
        expect($context->getHeaders())->toBe([]);
        expect($context->useApiUrl())->toBeTrue();
        expect($context->isResendable())->toBeTrue();
    });

    test('sends the context, the page and the model header when they are given', function (): void {
        $request = new SubjectSearchRequest(
            store: 'store-1',
            resource: $this->resource,
            action: $this->action,
            subject: $this->subject,
            context: (object) ['ip' => '10.0.0.1'],
            pageToken: 'token-1',
            pageLimit: 25,
            model: 'model-1',
        );

        $context = $request->getRequest($this->streamFactory);

        expect((string) $context->getBody())->toBe(
            '{' . $this->body . ',"context":{"ip":"10.0.0.1"},"page":{"token":"token-1","limit":25}}',
        );
        expect($context->getHeaders())->toBe(['Openfga-Authorization-Model-Id' => 'model-1']);
    });

    test('sends only the page token when no limit is given', function (): void {
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
            pageToken: 'token-1',
        );

        expect((string) $request->getRequest($this->streamFactory)->getBody())
            ->toBe('{' . $this->body . ',"page":{"token":"token-1"}}');
    });

    test('sends only the page limit when no token is given', function (): void {
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
            pageLimit: 1,
        );

        expect((string) $request->getRequest($this->streamFactory)->getBody())
            ->toBe('{' . $this->body . ',"page":{"limit":1}}');
    });

    test('encodes the store ID as one path segment', function (): void {
        $request = new SubjectSearchRequest(
            'a/b',
            $this->resource,
            $this->action,
            $this->subject,
        );

        expect($request->getRequest($this->streamFactory)->getUrl())->toBe('/stores/a%2Fb/access/v1/search/subject');
    });

    test('rejects an empty store ID', function (): void {
        new SubjectSearchRequest(
            '',
            $this->resource,
            $this->action,
            $this->subject,
        );
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_EMPTY));

    test('rejects a dot segment as the store ID', function (): void {
        new SubjectSearchRequest(
            '..',
            $this->resource,
            $this->action,
            $this->subject,
        );
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_INVALID));

    test('rejects an empty model ID', function (): void {
        try {
            new SubjectSearchRequest(
                'store-1',
                $this->resource,
                $this->action,
                $this->subject,
                model: '',
            );
            $this->fail('Expected a validation error');
        } catch (ClientException $exception) {
            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY));
        }
    });

    test('rejects a page limit outside 1 to 1000', function (int $limit): void {
        try {
            new SubjectSearchRequest(
                'store-1',
                $this->resource,
                $this->action,
                $this->subject,
                pageLimit: $limit,
            );
            $this->fail('Expected a validation error');
        } catch (ClientException $exception) {
            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())
                ->toBe(Translator::trans(Messages::REQUEST_AUTHZEN_PAGE_LIMIT_INVALID, ['limit' => $limit]));
        }
    })->with([0, 1001, -1, PHP_INT_MAX]);

    test('sends a page limit of 1 or 1000', function (int $limit): void {
        $request = new SubjectSearchRequest(
            'store-1',
            $this->resource,
            $this->action,
            $this->subject,
            pageLimit: $limit,
        );

        expect((string) $request->getRequest($this->streamFactory)->getBody())
            ->toBe('{' . $this->body . ',"page":{"limit":' . $limit . '}}');
    })->with([1, 1000]);
});
