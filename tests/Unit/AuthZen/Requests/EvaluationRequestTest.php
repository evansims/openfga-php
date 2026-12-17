<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\AuthZen\Models\{Action, Resource, Subject};
use OpenFGA\AuthZen\Requests\{EvaluationRequest, EvaluationRequestInterface};
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Network\RequestMethod;
use OpenFGA\Translation\Translator;
use stdClass;

describe('EvaluationRequest', function (): void {
    beforeEach(function (): void {
        $this->streamFactory = new Psr17Factory;
        $this->subject = new Subject('user', 'anne');
        $this->action = new Action('viewer');
        $this->resource = new Resource('document', 'roadmap');
    });

    test('implements EvaluationRequestInterface', function (): void {
        $request = new EvaluationRequest('store-1', $this->subject, $this->action, $this->resource);

        expect($request)->toBeInstanceOf(EvaluationRequestInterface::class);
    });

    test('returns what it was given', function (): void {
        $context = (object) ['ip' => '10.0.0.1'];
        $request = new EvaluationRequest(
            'store-1',
            $this->subject,
            $this->action,
            $this->resource,
            $context,
            'model-1',
        );

        expect($request->getStore())->toBe('store-1');
        expect($request->getSubject())->toBe($this->subject);
        expect($request->getAction())->toBe($this->action);
        expect($request->getResource())->toBe($this->resource);
        expect($request->getContext())->toBe($context);
        expect($request->getModel())->toBe('model-1');
    });

    test('posts the subject, action and resource to the evaluation endpoint', function (): void {
        $request = new EvaluationRequest('store-1', $this->subject, $this->action, $this->resource);

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/store-1/access/v1/evaluation');
        expect((string) $context->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"action":{"name":"viewer"},'
            . '"resource":{"type":"document","id":"roadmap"}}',
        );
        expect($context->getHeaders())->toBe([]);
        expect($context->useApiUrl())->toBeTrue();
        expect($context->isResendable())->toBeTrue();
    });

    test('sends the context and the model header when they are given', function (): void {
        $request = new EvaluationRequest(
            store: 'store-1',
            subject: new Subject('user', 'anne', ['department' => 'sales']),
            action: $this->action,
            resource: $this->resource,
            context: (object) ['ip' => '10.0.0.1'],
            model: 'model-1',
        );

        $context = $request->getRequest($this->streamFactory);

        expect((string) $context->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne","properties":{"department":"sales"}},"action":{"name":"viewer"},'
            . '"resource":{"type":"document","id":"roadmap"},"context":{"ip":"10.0.0.1"}}',
        );
        expect($context->getHeaders())->toBe(['Openfga-Authorization-Model-Id' => 'model-1']);
    });

    test('sends empty properties and an empty context as JSON objects', function (): void {
        $request = new EvaluationRequest(
            'store-1',
            new Subject('user', 'anne', []),
            $this->action,
            $this->resource,
            new stdClass,
        );

        expect((string) $request->getRequest($this->streamFactory)->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne","properties":{}},"action":{"name":"viewer"},'
            . '"resource":{"type":"document","id":"roadmap"},"context":{}}',
        );
    });

    test('encodes the store ID as one path segment', function (): void {
        $request = new EvaluationRequest('a/b', $this->subject, $this->action, $this->resource);

        expect($request->getRequest($this->streamFactory)->getUrl())->toBe('/stores/a%2Fb/access/v1/evaluation');
    });

    test('rejects an empty store ID', function (): void {
        try {
            new EvaluationRequest('', $this->subject, $this->action, $this->resource);
            $this->fail('Expected a validation error');
        } catch (ClientException $exception) {
            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(Translator::trans(Messages::REQUEST_STORE_ID_EMPTY));
        }
    });

    test('rejects a dot segment as the store ID', function (): void {
        new EvaluationRequest('..', $this->subject, $this->action, $this->resource);
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_INVALID));

    test('rejects an empty model ID', function (): void {
        try {
            new EvaluationRequest('store-1', $this->subject, $this->action, $this->resource, model: '');
            $this->fail('Expected a validation error');
        } catch (ClientException $exception) {
            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY));
        }
    });
});
