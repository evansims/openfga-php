<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen;

use DateTimeImmutable;
use OpenFGA\AuthZen\{AuthZen, AuthZenInterface};
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, Resource, ResourceFilter, Subject, SubjectFilter};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\AuthZen\Responses\{ActionSearchResponseInterface, ConfigurationResponseInterface, EvaluationResponseInterface, EvaluationsResponseInterface, ResourceSearchResponseInterface, SubjectSearchResponseInterface};
use OpenFGA\Exceptions\{ClientError, ClientException, NetworkError, NetworkException};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{AuthorizationModel, Store};
use OpenFGA\Models\Collections\TypeDefinitions;
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Translation\Translator;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

describe('AuthZen', function (): void {
    beforeEach(function (): void {
        $this->http = new RecordingHttpClient(static function (RequestInterface $request): ResponseInterface {
            $path = $request->getUri()->getPath();

            return RecordingHttpClient::json(200, match (true) {
                str_ends_with($path, '/access/v1/evaluation') => '{"decision":true,"context":{"id":"evaluation-1"}}',
                str_ends_with(
                    $path,
                    '/access/v1/evaluations',
                ) => '{"evaluations":[{"decision":true},{"decision":false}]}',
                str_ends_with($path, '/access/v1/search/subject') => '{"results":[{"type":"user","id":"anne"}],'
                    . '"page":{"next_token":"","count":1,"total":1}}',
                str_ends_with($path, '/access/v1/search/resource') => '{"results":[{"type":"document","id":"roadmap"}],'
                    . '"page":{"next_token":"token-2","count":1,"total":2}}',
                str_ends_with($path, '/access/v1/search/action') => '{"results":[{"name":"viewer"},{"name":"editor"}]}',
                default => '{"policy_decision_point":"https://fga.example.test/stores/store-1",'
                    . '"access_evaluation_endpoint":"https://fga.example.test/stores/store-1/access/v1/evaluation"}',
            });
        });
        $this->authZen = $this->http->client()->authZen();
    });

    test('is what the client returns from authZen()', function (): void {
        expect($this->authZen)->toBeInstanceOf(AuthZen::class);
        expect($this->authZen)->toBeInstanceOf(AuthZenInterface::class);
    });

    test('evaluate() posts the evaluation and returns the decision', function (): void {
        $result = $this->authZen->evaluate(
            store: 'store-1',
            subject: new Subject('user', 'anne'),
            action: new Action('viewer'),
            resource: new Resource('document', 'roadmap'),
            context: (object) ['ip' => '10.0.0.1'],
        );

        $sent = $this->http->requests[0];
        expect($sent->getMethod())->toBe('POST');
        expect((string) $sent->getUri())->toBe('https://fga.example.test/stores/store-1/access/v1/evaluation');
        expect((string) $sent->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"action":{"name":"viewer"},'
            . '"resource":{"type":"document","id":"roadmap"},"context":{"ip":"10.0.0.1"}}',
        );

        $response = $result->unwrap();
        expect($response)->toBeInstanceOf(EvaluationResponseInterface::class);
        expect($response->getDecision())->toBeTrue();
        expect($response->getContext())->toBe(['id' => 'evaluation-1']);
    });

    test('evaluations() posts the defaults once and returns the decisions in item order', function (): void {
        $result = $this->authZen->evaluations(
            store: 'store-1',
            evaluations: new EvaluationItems([
                new EvaluationItem(action: new Action('viewer')),
                new EvaluationItem(action: new Action('editor')),
            ]),
            subject: new Subject('user', 'anne'),
            resource: new Resource('document', 'roadmap'),
            semantic: EvaluationsSemantic::DENY_ON_FIRST_DENY,
        );

        $sent = $this->http->requests[0];
        expect($sent->getMethod())->toBe('POST');
        expect((string) $sent->getUri())->toBe('https://fga.example.test/stores/store-1/access/v1/evaluations');
        expect((string) $sent->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"resource":{"type":"document","id":"roadmap"},'
            . '"evaluations":[{"action":{"name":"viewer"}},{"action":{"name":"editor"}}],'
            . '"options":{"evaluations_semantic":"' . EvaluationsSemantic::DENY_ON_FIRST_DENY->value . '"}}',
        );

        $response = $result->unwrap();
        expect($response)->toBeInstanceOf(EvaluationsResponseInterface::class);
        expect($response->getEvaluations()->get(0)?->getDecision())->toBeTrue();
        expect($response->getEvaluations()->get(1)?->getDecision())->toBeFalse();
    });

    test('searchSubjects() posts the search and returns the subjects found', function (): void {
        $result = $this->authZen->searchSubjects(
            store: 'store-1',
            resource: new Resource('document', 'roadmap'),
            action: new Action('viewer'),
            subject: new SubjectFilter('user'),
            pageToken: 'token-1',
            pageLimit: 50,
        );

        $sent = $this->http->requests[0];
        expect($sent->getMethod())->toBe('POST');
        expect((string) $sent->getUri())->toBe('https://fga.example.test/stores/store-1/access/v1/search/subject');
        expect((string) $sent->getBody())->toBe(
            '{"resource":{"type":"document","id":"roadmap"},"action":{"name":"viewer"},"subject":{"type":"user"},'
            . '"page":{"token":"token-1","limit":50}}',
        );

        $response = $result->unwrap();
        expect($response)->toBeInstanceOf(SubjectSearchResponseInterface::class);
        expect($response->getResults()->get(0)?->getId())->toBe('anne');
        expect($response->getPage()?->getNextToken())->toBe('');
    });

    test('searchResources() posts the search and returns the resources found', function (): void {
        $result = $this->authZen->searchResources(
            store: 'store-1',
            subject: new Subject('user', 'anne'),
            action: new Action('viewer'),
            resource: new ResourceFilter('document'),
        );

        $sent = $this->http->requests[0];
        expect($sent->getMethod())->toBe('POST');
        expect((string) $sent->getUri())->toBe('https://fga.example.test/stores/store-1/access/v1/search/resource');
        expect((string) $sent->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"action":{"name":"viewer"},"resource":{"type":"document"}}',
        );

        $response = $result->unwrap();
        expect($response)->toBeInstanceOf(ResourceSearchResponseInterface::class);
        expect($response->getResults()->get(0)?->getId())->toBe('roadmap');
        expect($response->getPage()?->getNextToken())->toBe('token-2');
    });

    test('searchActions() posts the search and returns the actions found', function (): void {
        $result = $this->authZen->searchActions(
            store: 'store-1',
            subject: new Subject('user', 'anne'),
            resource: new Resource('document', 'roadmap'),
        );

        $sent = $this->http->requests[0];
        expect($sent->getMethod())->toBe('POST');
        expect((string) $sent->getUri())->toBe('https://fga.example.test/stores/store-1/access/v1/search/action');
        expect((string) $sent->getBody())->toBe(
            '{"subject":{"type":"user","id":"anne"},"resource":{"type":"document","id":"roadmap"}}',
        );

        $response = $result->unwrap();
        expect($response)->toBeInstanceOf(ActionSearchResponseInterface::class);
        expect($response->getResults())->toHaveCount(2);
        expect($response->getResults()->get(1)?->getName())->toBe('editor');
        expect($response->getPage())->toBeNull();
    });

    test('configuration() reads the well-known configuration of the store', function (): void {
        $result = $this->authZen->configuration(store: 'store-1');

        $sent = $this->http->requests[0];
        expect($sent->getMethod())->toBe('GET');
        expect((string) $sent->getUri())->toBe('https://fga.example.test/.well-known/authzen-configuration/store-1');
        expect((string) $sent->getBody())->toBe('');

        $response = $result->unwrap();
        expect($response)->toBeInstanceOf(ConfigurationResponseInterface::class);
        expect($response->getPolicyDecisionPoint())->toBe('https://fga.example.test/stores/store-1');
    });

    test('a store object is sent by its ID', function (callable $call): void {
        $store = new Store(
            id: 'store-123',
            name: 'Documents',
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );

        expect($call($this->authZen, $store)->succeeded())->toBeTrue();
        expect($this->http->requests[0]->getUri()->getPath())->toContain('/store-123');
    })->with('authzen calls');

    test('an empty store ID fails without sending anything', function (callable $call): void {
        $result = $call($this->authZen, '');

        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(Translator::trans(Messages::REQUEST_STORE_ID_EMPTY));
        expect($this->http->requests)->toBe([]);
    })->with('authzen calls');

    test('sends the model ID as a header when a model is given', function (callable $call, AuthorizationModel | string $model): void {
        expect($call($this->authZen, 'store-1', $model)->succeeded())->toBeTrue();
        expect($this->http->requests[0]->getHeaderLine('Openfga-Authorization-Model-Id'))->toBe('model-1');
    })->with('authzen calls with a model')->with([
        'a model ID' => ['model-1'],
        'a model object' => [fn (): AuthorizationModel => new AuthorizationModel(
            id: 'model-1',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: new TypeDefinitions([]),
        )],
    ]);

    test('sends no model header when no model is given', function (callable $call): void {
        expect($call($this->authZen, 'store-1')->succeeded())->toBeTrue();
        expect($this->http->requests[0]->hasHeader('Openfga-Authorization-Model-Id'))->toBeFalse();
    })->with('authzen calls');

    test('an empty model ID fails without sending anything', function (callable $call): void {
        $result = $call($this->authZen, 'store-1', '');

        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY));
        expect($this->http->requests)->toBe([]);
    })->with('authzen calls with a model');

    test('a page limit outside 1 to 1000 fails without sending anything', function (callable $search, int $limit): void {
        $result = $search($this->authZen, $limit);

        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())
            ->toBe(Translator::trans(Messages::REQUEST_AUTHZEN_PAGE_LIMIT_INVALID, ['limit' => $limit]));
        expect($this->http->requests)->toBe([]);
    })->with('authzen searches')->with([0, 1001, -1]);

    test('a page limit of 1 or 1000 is sent', function (callable $search, int $limit): void {
        expect($search($this->authZen, $limit)->succeeded())->toBeTrue();
        expect((string) $this->http->requests[0]->getBody())->toEndWith('"page":{"limit":' . $limit . '}}');
    })->with('authzen searches')->with([1, 1000]);

    test('a server without AuthZEN gives an undefined endpoint failure', function (callable $call): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => RecordingHttpClient::json(
                404,
                '{"code":"undefined_endpoint","message":"Not Found"}',
            ),
        );

        $result = $call($http->client()->authZen(), 'store-1');

        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(NetworkException::class);
        expect($result->err()->kind())->toBe(NetworkError::UndefinedEndpoint);
    })->with('authzen calls');

    test('getLastRequest() after a call is the request that call sent', function (callable $call): void {
        $client = $this->http->client();
        $client->getStore(store: 'store-0');

        $call($client->authZen(), 'store-1');

        expect($this->http->requests)->toHaveCount(2);
        expect((string) $client->getLastRequest()?->getUri())->toBe((string) $this->http->requests[1]->getUri());
        expect($client->getLastRequest()?->getMethod())->toBe($this->http->requests[1]->getMethod());
    })->with('authzen calls');

    test('getLastRequest() after a call that sent nothing is null', function (): void {
        $client = $this->http->client();
        $client->getStore(store: 'store-0');

        $client->authZen()->configuration(store: '');

        expect($client->getLastRequest())->toBeNull();
    });

    test('a failure message is in the client\'s language', function (): void {
        $client = $this->http->client(options: ['language' => Language::German]);
        $locale = Translator::getDefaultLocale();

        $result = $client->authZen()->searchActions(
            store: 'store-1',
            subject: new Subject('user', 'anne'),
            resource: new Resource('document', 'roadmap'),
            pageLimit: 0,
        );

        expect($result->err()->getMessage())->toBe(
            Translator::trans(Messages::REQUEST_AUTHZEN_PAGE_LIMIT_INVALID, ['limit' => 0], Language::German),
        );
        expect($result->err()->getMessage())
            ->not->toBe(
                Translator::trans(Messages::REQUEST_AUTHZEN_PAGE_LIMIT_INVALID, ['limit' => 0], Language::English),
            );
        expect(Translator::getDefaultLocale())->toBe($locale);
    });
});

dataset('authzen calls with a model', [
    'evaluate()' => [static fn (
        AuthZenInterface $authZen,
        Store | string $store,
        AuthorizationModel | string | null $model = null,
    ) => $authZen->evaluate(
        store: $store,
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new Resource('document', 'roadmap'),
        model: $model,
    )],
    'evaluations()' => [static fn (
        AuthZenInterface $authZen,
        Store | string $store,
        AuthorizationModel | string | null $model = null,
    ) => $authZen->evaluations(
        store: $store,
        evaluations: new EvaluationItems(
            [
                new EvaluationItem(
                    new Subject('user', 'anne'),
                    new Action('viewer'),
                    new Resource('document', 'roadmap'),
                ),
            ],
        ),
        model: $model,
    )],
    'searchSubjects()' => [static fn (
        AuthZenInterface $authZen,
        Store | string $store,
        AuthorizationModel | string | null $model = null,
    ) => $authZen->searchSubjects(
        store: $store,
        resource: new Resource('document', 'roadmap'),
        action: new Action('viewer'),
        subject: new SubjectFilter('user'),
        model: $model,
    )],
    'searchResources()' => [static fn (
        AuthZenInterface $authZen,
        Store | string $store,
        AuthorizationModel | string | null $model = null,
    ) => $authZen->searchResources(
        store: $store,
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new ResourceFilter('document'),
        model: $model,
    )],
    'searchActions()' => [static fn (
        AuthZenInterface $authZen,
        Store | string $store,
        AuthorizationModel | string | null $model = null,
    ) => $authZen->searchActions(
        store: $store,
        subject: new Subject('user', 'anne'),
        resource: new Resource('document', 'roadmap'),
        model: $model,
    )],
]);

dataset('authzen calls', [
    'evaluate()' => [static fn (AuthZenInterface $authZen, Store | string $store) => $authZen->evaluate(
        store: $store,
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new Resource('document', 'roadmap'),
    )],
    'evaluations()' => [static fn (AuthZenInterface $authZen, Store | string $store) => $authZen->evaluations(
        store: $store,
        evaluations: new EvaluationItems(
            [
                new EvaluationItem(
                    new Subject('user', 'anne'),
                    new Action('viewer'),
                    new Resource('document', 'roadmap'),
                ),
            ],
        ),
    )],
    'searchSubjects()' => [static fn (AuthZenInterface $authZen, Store | string $store) => $authZen->searchSubjects(
        store: $store,
        resource: new Resource('document', 'roadmap'),
        action: new Action('viewer'),
        subject: new SubjectFilter('user'),
    )],
    'searchResources()' => [static fn (AuthZenInterface $authZen, Store | string $store) => $authZen->searchResources(
        store: $store,
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new ResourceFilter('document'),
    )],
    'searchActions()' => [static fn (AuthZenInterface $authZen, Store | string $store) => $authZen->searchActions(
        store: $store,
        subject: new Subject('user', 'anne'),
        resource: new Resource('document', 'roadmap'),
    )],
    'configuration()' => [
        static fn (AuthZenInterface $authZen, Store | string $store) => $authZen->configuration(store: $store),
    ],
]);

dataset('authzen searches', [
    'searchSubjects()' => [static fn (AuthZenInterface $authZen, int $limit) => $authZen->searchSubjects(
        store: 'store-1',
        resource: new Resource('document', 'roadmap'),
        action: new Action('viewer'),
        subject: new SubjectFilter('user'),
        pageLimit: $limit,
    )],
    'searchResources()' => [static fn (AuthZenInterface $authZen, int $limit) => $authZen->searchResources(
        store: 'store-1',
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new ResourceFilter('document'),
        pageLimit: $limit,
    )],
    'searchActions()' => [static fn (AuthZenInterface $authZen, int $limit) => $authZen->searchActions(
        store: 'store-1',
        subject: new Subject('user', 'anne'),
        resource: new Resource('document', 'roadmap'),
        pageLimit: $limit,
    )],
]);
