<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use Closure;
use Nyholm\Psr7\Request;
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, Resource, ResourceFilter, Subject, SubjectFilter};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Models\{Assertion, AssertionTupleKey, BatchCheckItem, UserTypeFilter};
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, TypeDefinitions, UserTypeFilters};
use OpenFGA\Services\{AuthenticationService, HttpServiceInterface, StoreServiceInterface, TelemetryService};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;

use function array_column;
use function count;
use function iterator_to_array;
use function OpenFGA\{tuple, tuples};
use function str_contains;

describe('Client telemetry', function (): void {
    beforeEach(function (): void {
        $this->client = static fn (array $options, ?Closure $answer = null): Client => (new RecordingHttpClient(
            $answer ?? static fn () => RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}'),
        ))->client(null, $options);
        $this->refused = static fn (): ResponseInterface => RecordingHttpClient::json(
            400,
            '{"code":"validation_error","message":"refused"}',
        );
        $this->streamed = static fn (): ResponseInterface => RecordingHttpClient::json(
            200,
            "{\"result\":{\"object\":\"document:1\"}}\n",
        );
    });

    test('records the HTTP events of its own calls only, on a dispatcher it shares', function (): void {
        $shared = new EventDispatcher;
        $a = new MockTelemetry;
        $b = new MockTelemetry;
        $clientA = ($this->client)(['telemetry' => $a, 'eventDispatcher' => $shared]);
        $clientB = ($this->client)(['telemetry' => $b, 'eventDispatcher' => $shared]);

        $clientB->listStores();
        $clientA->listStores();

        expect(array_column($a->recordedSpans, 'name'))->toBe(['http.request.sent', 'http.response.received']);
        expect(array_column($b->recordedSpans, 'name'))->toBe(['http.request.sent', 'http.response.received']);
    });

    test('records each HTTP event once when clients share a dispatcher and a provider', function (): void {
        $shared = new EventDispatcher;
        $telemetry = new MockTelemetry;

        ($this->client)(['telemetry' => $telemetry, 'eventDispatcher' => $shared])->listStores();
        ($this->client)(['telemetry' => $telemetry, 'eventDispatcher' => $shared])->listStores();

        expect(array_column($telemetry->recordedSpans, 'name'))->toBe([
            'http.request.sent',
            'http.response.received',
            'http.request.sent',
            'http.response.received',
        ]);
    });

    test('fails the call when your HTTP event listener throws', function (string $event): void {
        $dispatcher = new EventDispatcher;
        $dispatcher->addListener($event, static function (): never {
            throw new RuntimeException('listener failed');
        });

        $result = ($this->client)(['telemetry' => new MockTelemetry, 'eventDispatcher' => $dispatcher])->listStores();

        expect($result->failed())->toBeTrue();
    })->with([HttpRequestSentEvent::class, HttpResponseReceivedEvent::class]);

    test('drops what your operation event listener throws', function (string $event): void {
        $telemetry = new MockTelemetry;
        $dispatcher = new EventDispatcher;
        $dispatcher->addListener($event, static function (): never {
            throw new RuntimeException('listener failed');
        });

        $result = ($this->client)(['telemetry' => $telemetry, 'eventDispatcher' => $dispatcher])->listStores();

        expect($result->succeeded())->toBeTrue();
        expect($telemetry->operations[0]['ends'])->toBe([['success' => true, 'exception' => null]]);
    })->with([OperationStartedEvent::class, OperationCompletedEvent::class]);

    test('adds no listener to the dispatcher you give it', function (): void {
        $shared = new EventDispatcher;

        ($this->client)(['telemetry' => new MockTelemetry, 'eventDispatcher' => $shared])->listStores();

        expect($shared->hasListeners(HttpRequestSentEvent::class))->toBeFalse();
        expect($shared->hasListeners(HttpResponseReceivedEvent::class))->toBeFalse();
        expect($shared->hasListeners(OperationStartedEvent::class))->toBeFalse();
        expect($shared->hasListeners(OperationCompletedEvent::class))->toBeFalse();
    });

    test('records HTTP event spans when a service is injected', function (Closure $service): void {
        $telemetry = new MockTelemetry;

        ($this->client)(['telemetry' => $telemetry] + $service())->listStores();

        expect(array_column($telemetry->recordedSpans, 'name'))->toBe(['http.request.sent', 'http.response.received']);
    })->with([
        'authenticationService' => [static fn () => ['authenticationService' => new AuthenticationService]],
        'telemetryService' => [static fn () => ['telemetryService' => new TelemetryService(new MockTelemetry)]],
    ]);

    test('a provider that throws while recording an HTTP event does not fail the call', function (): void {
        $client = ($this->client)(['telemetry' => new MockTelemetry(['recordSpan'])]);

        expect($client->listStores()->succeeded())->toBeTrue();
    });

    test('records each API call as one operation named after its method', function (
        Closure $call,
        string $operation,
        string $store,
        ?string $model,
    ): void {
        $client = ($this->client)(
            ['telemetry' => $telemetry = new MockTelemetry, 'httpMaxRetries' => 0],
            $this->refused,
        );

        $call($client);

        expect($telemetry->operations)->toHaveCount(1);
        expect($telemetry->operations[0]['operation'])->toBe($operation);
        expect($telemetry->operations[0]['store'])->toBe($store);
        expect($telemetry->operations[0]['model'])->toBe($model);
        expect($telemetry->operations[0]['ends'])->toHaveCount(1);
    })->with('client operations');

    test('records nothing for dsl()', function (): void {
        $client = ($this->client)(
            ['telemetry' => $telemetry = new MockTelemetry, 'httpMaxRetries' => 0],
            $this->refused,
        );

        $client->dsl("model\n  schema 1.1\n\ntype user\n");

        expect($telemetry->operations)->toBe([]);
    });

    test('records a call whose work throws as failed and rethrows', function (): void {
        $stores = $this->createStub(StoreServiceInterface::class);
        $stores->method('listStores')->willThrowException(new RuntimeException('broken service'));
        $client = ($this->client)(['telemetry' => $telemetry = new MockTelemetry, 'storeService' => $stores]);

        expect(static fn () => $client->listStores())->toThrow(RuntimeException::class, 'broken service');
        expect($telemetry->operations)->toHaveCount(1);
        expect($telemetry->operations[0]['ends'])->toHaveCount(1);
        expect($telemetry->operations[0]['ends'][0]['success'])->toBeFalse();
    });

    test('ends a streamed operation after its stream is read', function (): void {
        $client = ($this->client)(['telemetry' => $telemetry = new MockTelemetry], $this->streamed);

        $result = $client->streamedListObjects(
            store: 'store-id',
            model: 'model-id',
            type: 'document',
            relation: 'viewer',
            user: 'user:anne',
        );

        expect($telemetry->operations[0]['ends'])->toBe([]);

        iterator_to_array($result->unwrap(), false);

        expect($telemetry->operations[0]['ends'])->toHaveCount(1);
        expect($telemetry->operations[0]['ends'][0]['success'])->toBeTrue();
    });

    test('a call made while a stream is read records its own operation', function (): void {
        $streamed = $this->streamed;
        $client = ($this->client)(
            ['telemetry' => $telemetry = new MockTelemetry],
            static fn (RequestInterface $request): ResponseInterface => str_contains(
                $request->getUri()->getPath(),
                'streamed-list-objects',
            ) ? $streamed() : RecordingHttpClient::json(200, '{"allowed":true}'),
        );

        $stream = $client->streamedListObjects(
            store: 'store-id',
            model: 'model-id',
            type: 'document',
            relation: 'viewer',
            user: 'user:anne',
        )->unwrap();

        foreach ($stream as $listed) {
            $client->check(
                store: 'store-id',
                model: 'model-id',
                tuple: tuple('user:anne', 'viewer', $listed->getObject()),
            );
        }

        expect(array_column($telemetry->operations, 'operation'))->toBe(['streamedListObjects', 'check']);

        foreach ($telemetry->operations as $operation) {
            expect($operation['ends'])->toHaveCount(1);
            expect($operation['ends'][0]['success'])->toBeTrue();
        }
    });

    test('dispatches the operation events to your dispatcher without a telemetry provider', function (): void {
        $dispatcher = new EventDispatcher;
        $started = [];
        $completed = [];
        $dispatcher->addListener(
            OperationStartedEvent::class,
            static function (OperationStartedEvent $event) use (&$started): void {
                $started[] = $event;
            },
        );
        $dispatcher->addListener(
            OperationCompletedEvent::class,
            static function (OperationCompletedEvent $event) use (&$completed): void {
                $completed[] = $event;
            },
        );
        $client = ($this->client)(['eventDispatcher' => $dispatcher]);

        $client->check(store: 'store-id', model: 'model-id', tuple: tuple('user:anne', 'viewer', 'document:roadmap'));

        expect($started)->toHaveCount(1);
        expect($completed)->toHaveCount(1);

        foreach ([$started[0], $completed[0]] as $event) {
            expect($event->getOperation())->toBe('check');
            expect($event->getStoreId())->toBe('store-id');
            expect($event->getModelId())->toBe('model-id');
        }

        $client->listStores();

        expect($started)->toHaveCount(2);
        expect($completed)->toHaveCount(2);
        expect($started[1]->getOperation())->toBe('listStores');
        expect($started[1]->getStoreId())->toBeNull();
        expect($started[1]->getModelId())->toBeNull();
        expect($completed[1]->getStoreId())->toBeNull();
        expect($completed[1]->getModelId())->toBeNull();
    });

    test('records operations when the HTTP service is injected', function (): void {
        $httpService = $this->createStub(HttpServiceInterface::class);
        $httpService->method('send')->willReturn(
            RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}'),
        );
        $httpService->method('getLastRequest')->willReturn(
            new Request('GET', 'https://fga.example.test/stores'),
        );
        $client = ($this->client)(['telemetry' => $telemetry = new MockTelemetry, 'httpService' => $httpService]);

        $client->listStores();

        expect(count($telemetry->operations))->toBe(1);
        expect($telemetry->operations[0]['operation'])->toBe('listStores');
        expect($telemetry->operations[0]['ends'])->toHaveCount(1);
        expect($telemetry->operations[0]['ends'][0]['success'])->toBeTrue();
    });
});

dataset('client operations', [
    'batchCheck()' => [static fn (Client $c) => $c->batchCheck(
        store: 'store-id',
        model: 'model-id',
        checks: new BatchCheckItems([
            new BatchCheckItem(tuple('user:anne', 'viewer', 'document:roadmap'), 'anne-check'),
        ]),
    ), 'batchCheck', 'store-id', 'model-id'],
    'check()' => [static fn (Client $c) => $c->check(
        store: 'store-id',
        model: 'model-id',
        tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
    ), 'check', 'store-id', 'model-id'],
    'createAuthorizationModel()' => [static fn (Client $c) => $c->createAuthorizationModel(
        store: 'store-id',
        typeDefinitions: new TypeDefinitions([]),
    ), 'createAuthorizationModel', 'store-id', null],
    'createStore()' => [static fn (Client $c) => $c->createStore(name: 'roadmap'), 'createStore', '', null],
    'deleteStore()' => [static fn (Client $c) => $c->deleteStore(store: 'store-id'), 'deleteStore', 'store-id', null],
    'executeAssertions()' => [static fn (Client $c) => $c->executeAssertions(
        store: 'store-id',
        model: 'model-id',
    ), 'executeAssertions', 'store-id', 'model-id'],
    'expand()' => [static fn (Client $c) => $c->expand(
        store: 'store-id',
        tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
        model: 'model-id',
    ), 'expand', 'store-id', 'model-id'],
    'getAssertionStatistics()' => [static fn (Client $c) => $c->getAssertionStatistics(
        store: 'store-id',
        model: 'model-id',
    ), 'getAssertionStatistics', 'store-id', 'model-id'],
    'getAuthorizationModel()' => [static fn (Client $c) => $c->getAuthorizationModel(
        store: 'store-id',
        model: 'model-id',
    ), 'getAuthorizationModel', 'store-id', 'model-id'],
    'getStore()' => [static fn (Client $c) => $c->getStore(store: 'store-id'), 'getStore', 'store-id', null],
    'getTupleStatistics()' => [
        static fn (Client $c) => $c->getTupleStatistics(store: 'store-id'),
        'getTupleStatistics',
        'store-id',
        null,
    ],
    'listAuthorizationModels()' => [
        static fn (Client $c) => $c->listAuthorizationModels(store: 'store-id'),
        'listAuthorizationModels',
        'store-id',
        null,
    ],
    'listObjects()' => [static fn (Client $c) => $c->listObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    ), 'listObjects', 'store-id', 'model-id'],
    'listStores()' => [static fn (Client $c) => $c->listStores(), 'listStores', '', null],
    'listTupleChanges()' => [
        static fn (Client $c) => $c->listTupleChanges(store: 'store-id'),
        'listTupleChanges',
        'store-id',
        null,
    ],
    'listUsers()' => [static fn (Client $c) => $c->listUsers(
        store: 'store-id',
        model: 'model-id',
        object: 'document:roadmap',
        relation: 'viewer',
        userFilters: new UserTypeFilters([new UserTypeFilter('user')]),
    ), 'listUsers', 'store-id', 'model-id'],
    'readAssertions()' => [static fn (Client $c) => $c->readAssertions(
        store: 'store-id',
        model: 'model-id',
    ), 'readAssertions', 'store-id', 'model-id'],
    'readTuples()' => [static fn (Client $c) => $c->readTuples(store: 'store-id'), 'readTuples', 'store-id', null],
    'streamedListObjects()' => [static fn (Client $c) => $c->streamedListObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    ), 'streamedListObjects', 'store-id', 'model-id'],
    'tupleExists()' => [static fn (Client $c) => $c->tupleExists(
        store: 'store-id',
        tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
    ), 'tupleExists', 'store-id', null],
    'writeAssertions()' => [static fn (Client $c) => $c->writeAssertions(
        store: 'store-id',
        model: 'model-id',
        assertions: new Assertions([
            new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
        ]),
    ), 'writeAssertions', 'store-id', 'model-id'],
    'writeTuples()' => [static fn (Client $c) => $c->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:roadmap')),
    ), 'writeTuples', 'store-id', 'model-id'],
    'authZen()->evaluate()' => [static fn (Client $c) => $c->authZen()->evaluate(
        store: 'store-id',
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new Resource('document', 'roadmap'),
        model: 'model-id',
    ), 'authZenEvaluation', 'store-id', 'model-id'],
    'authZen()->evaluations()' => [static fn (Client $c) => $c->authZen()->evaluations(
        store: 'store-id',
        evaluations: new EvaluationItems([
            new EvaluationItem(new Subject('user', 'anne'), new Action('viewer'), new Resource('document', 'roadmap')),
        ]),
        model: 'model-id',
    ), 'authZenEvaluations', 'store-id', 'model-id'],
    'authZen()->searchSubjects()' => [static fn (Client $c) => $c->authZen()->searchSubjects(
        store: 'store-id',
        resource: new Resource('document', 'roadmap'),
        action: new Action('viewer'),
        subject: new SubjectFilter('user'),
        model: 'model-id',
    ), 'authZenSearchSubjects', 'store-id', 'model-id'],
    'authZen()->searchResources()' => [static fn (Client $c) => $c->authZen()->searchResources(
        store: 'store-id',
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new ResourceFilter('document'),
        model: 'model-id',
    ), 'authZenSearchResources', 'store-id', 'model-id'],
    'authZen()->searchActions()' => [static fn (Client $c) => $c->authZen()->searchActions(
        store: 'store-id',
        subject: new Subject('user', 'anne'),
        resource: new Resource('document', 'roadmap'),
        model: 'model-id',
    ), 'authZenSearchActions', 'store-id', 'model-id'],
    'authZen()->configuration()' => [
        static fn (Client $c) => $c->authZen()->configuration(store: 'store-id'),
        'authZenConfiguration',
        'store-id',
        null,
    ],
]);
