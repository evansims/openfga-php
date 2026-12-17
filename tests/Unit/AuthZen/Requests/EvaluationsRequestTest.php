<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, Resource, Subject};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\AuthZen\Requests\{EvaluationsRequest, EvaluationsRequestInterface};
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Network\RequestMethod;
use OpenFGA\Translation\Translator;

describe('EvaluationsRequest', function (): void {
    beforeEach(function (): void {
        $this->streamFactory = new Psr17Factory;
    });

    test('implements EvaluationsRequestInterface', function (): void {
        $request = new EvaluationsRequest('store-1', new EvaluationItems);

        expect($request)->toBeInstanceOf(EvaluationsRequestInterface::class);
    });

    test('returns what it was given', function (): void {
        $evaluations = new EvaluationItems(new EvaluationItem(action: new Action('viewer')));
        $subject = new Subject('user', 'anne');
        $action = new Action('editor');
        $resource = new Resource('document', 'roadmap');
        $context = (object) ['ip' => '10.0.0.1'];

        $request = new EvaluationsRequest(
            'store-1',
            $evaluations,
            $subject,
            $action,
            $resource,
            $context,
            EvaluationsSemantic::DENY_ON_FIRST_DENY,
            'model-1',
        );

        expect($request->getStore())->toBe('store-1');
        expect($request->getEvaluations())->toBe($evaluations);
        expect($request->getSubject())->toBe($subject);
        expect($request->getAction())->toBe($action);
        expect($request->getResource())->toBe($resource);
        expect($request->getContext())->toBe($context);
        expect($request->getSemantic())->toBe(EvaluationsSemantic::DENY_ON_FIRST_DENY);
        expect($request->getModel())->toBe('model-1');
    });

    test('has no defaults, semantic or model unless they are given', function (): void {
        $request = new EvaluationsRequest('store-1', new EvaluationItems);

        expect($request->getSubject())->toBeNull();
        expect($request->getAction())->toBeNull();
        expect($request->getResource())->toBeNull();
        expect($request->getContext())->toBeNull();
        expect($request->getSemantic())->toBeNull();
        expect($request->getModel())->toBeNull();
    });

    test('posts the defaults once and each item with only what it sets', function (): void {
        $request = new EvaluationsRequest(
            store: 'store-1',
            evaluations: new EvaluationItems(
                new EvaluationItem(action: new Action('viewer')),
                new EvaluationItem(action: new Action('editor'), resource: new Resource('document', 'budget')),
            ),
            subject: new Subject('user', 'anne'),
            resource: new Resource('document', 'roadmap'),
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/store-1/access/v1/evaluations');
        expect((string) $context->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"resource":{"type":"document","id":"roadmap"},'
            . '"evaluations":[{"action":{"name":"viewer"}},'
            . '{"action":{"name":"editor"},"resource":{"type":"document","id":"budget"}}]}',
        );
        expect($context->getHeaders())->toBe([]);
        expect($context->useApiUrl())->toBeTrue();
        expect($context->isResendable())->toBeTrue();
    });

    test('sends an item that sets nothing as an empty object', function (): void {
        $request = new EvaluationsRequest('store-1', new EvaluationItems(new EvaluationItem));

        expect((string) $request->getRequest($this->streamFactory)->getBody())->toBe('{"evaluations":[{}]}');
    });

    test('sends an empty list of evaluations as an empty array', function (): void {
        $request = new EvaluationsRequest(
            'store-1',
            new EvaluationItems,
            new Subject('user', 'anne'),
            new Action('viewer'),
            new Resource('document', 'roadmap'),
        );

        expect((string) $request->getRequest($this->streamFactory)->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"action":{"name":"viewer"},'
            . '"resource":{"type":"document","id":"roadmap"},"evaluations":[]}',
        );
    });

    test('sends the context, the semantic and the model header when they are given', function (): void {
        $request = new EvaluationsRequest(
            store: 'store-1',
            evaluations: new EvaluationItems(new EvaluationItem(action: new Action('viewer'))),
            subject: new Subject('user', 'anne'),
            action: new Action('editor'),
            resource: new Resource('document', 'roadmap'),
            context: (object) ['ip' => '10.0.0.1'],
            semantic: EvaluationsSemantic::PERMIT_ON_FIRST_PERMIT,
            model: 'model-1',
        );

        $context = $request->getRequest($this->streamFactory);

        expect((string) $context->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"action":{"name":"editor"},'
            . '"resource":{"type":"document","id":"roadmap"},"context":{"ip":"10.0.0.1"},'
            . '"evaluations":[{"action":{"name":"viewer"}}],'
            . '"options":{"evaluations_semantic":"permit_on_first_permit"}}',
        );
        expect($context->getHeaders())->toBe(['Openfga-Authorization-Model-Id' => 'model-1']);
    });

    test('rejects an empty store ID', function (): void {
        new EvaluationsRequest('', new EvaluationItems);
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_EMPTY));

    test('rejects a dot segment as the store ID', function (): void {
        new EvaluationsRequest('.', new EvaluationItems);
    })->throws(ClientException::class, Translator::trans(Messages::REQUEST_STORE_ID_INVALID));

    test('rejects an empty model ID', function (): void {
        try {
            new EvaluationsRequest('store-1', new EvaluationItems, model: '');
            $this->fail('Expected a validation error');
        } catch (ClientException $exception) {
            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY));
        }
    });
});
