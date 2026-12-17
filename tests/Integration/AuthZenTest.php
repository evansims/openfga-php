<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\AuthZen\Models\{Action, ActionInterface, EvaluationItem, EvaluationResultInterface, Resource, ResourceFilter, ResourceInterface, Subject, SubjectFilter, SubjectInterface};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\Client;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Results\{FailureInterface, ResultInterface, SuccessInterface};

use function count;
use function OpenFGA\{tuple, tuples};

describe('AuthZEN against OpenFGA', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaAuthZenUrl());

        $this->storeId = $this->client->createStore(name: 'authzen-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define viewer: [user]
                define editor: [user]
            DSL;

        $model = $this->client->dsl($dsl)->rethrow()->unwrap();

        $this->modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            writes: tuples(
                tuple('user:anne', 'viewer', 'document:roadmap'),
                tuple('user:bob', 'editor', 'document:roadmap'),
            ),
        )->rethrow();

        $this->roadmap = new Resource('document', 'roadmap');
        $this->viewer = new Action('viewer');
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('evaluate() answers with the decision for one subject, action and resource', function (): void {
        $anne = $this->client->authZen()->evaluate(
            store: $this->storeId,
            subject: new Subject('user', 'anne'),
            action: $this->viewer,
            resource: $this->roadmap,
        )->rethrow()->unwrap();

        $bob = $this->client->authZen()->evaluate(
            store: $this->storeId,
            subject: new Subject('user', 'bob'),
            action: $this->viewer,
            resource: $this->roadmap,
        )->rethrow()->unwrap();

        expect($anne->getDecision())->toBeTrue();
        expect($bob->getDecision())->toBeFalse();
    });

    test('evaluations() answers each item in order, using the defaults for what an item leaves out', function (): void {
        $decisions = $this->client->authZen()->evaluations(
            store: $this->storeId,
            evaluations: new EvaluationItems([
                new EvaluationItem(action: $this->viewer),
                new EvaluationItem(action: new Action('editor')),
            ]),
            subject: new Subject('user', 'anne'),
            resource: $this->roadmap,
        )->rethrow()->unwrap()->getEvaluations()->toArray();

        expect(array_map(static fn (EvaluationResultInterface $result): bool => $result->getDecision(), $decisions))
            ->toBe([true, false]);
    });

    test('evaluations() with deny on first deny stops where the server stops', function (): void {
        $items = new EvaluationItems([
            new EvaluationItem(action: new Action('editor')),
            new EvaluationItem(action: $this->viewer),
        ]);

        $decisions = $this->client->authZen()->evaluations(
            store: $this->storeId,
            evaluations: $items,
            subject: new Subject('user', 'anne'),
            resource: $this->roadmap,
            semantic: EvaluationsSemantic::DENY_ON_FIRST_DENY,
        )->rethrow()->unwrap()->getEvaluations();

        expect(count($decisions))->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(count($items));
        expect($decisions->first()?->getDecision())->toBeFalse();
    });

    test('evaluations() without items evaluates the defaults as one evaluation', function (): void {
        $decisions = $this->client->authZen()->evaluations(
            store: $this->storeId,
            evaluations: new EvaluationItems([]),
            subject: new Subject('user', 'anne'),
            action: $this->viewer,
            resource: $this->roadmap,
        )->rethrow()->unwrap()->getEvaluations()->toArray();

        expect(array_map(static fn (EvaluationResultInterface $result): bool => $result->getDecision(), $decisions))
            ->toBe([true]);
    });

    test('searchSubjects() finds the subjects that may perform the action', function (): void {
        $subjects = $this->client->authZen()->searchSubjects(
            store: $this->storeId,
            resource: $this->roadmap,
            action: $this->viewer,
            subject: new SubjectFilter('user'),
        )->rethrow()->unwrap()->getResults()->toArray();

        expect(array_map(static fn (SubjectInterface $subject): string => $subject->getId(), $subjects))
            ->toBe(['anne']);
    });

    test('searchResources() finds the resources the subject may act on', function (): void {
        $resources = $this->client->authZen()->searchResources(
            store: $this->storeId,
            subject: new Subject('user', 'anne'),
            action: $this->viewer,
            resource: new ResourceFilter('document'),
        )->rethrow()->unwrap()->getResults()->toArray();

        expect(array_map(static fn (ResourceInterface $resource): string => $resource->getId(), $resources))
            ->toBe(['roadmap']);
    });

    test('searchActions() finds the actions the subject may perform', function (): void {
        $actions = $this->client->authZen()->searchActions(
            store: $this->storeId,
            subject: new Subject('user', 'bob'),
            resource: $this->roadmap,
        )->rethrow()->unwrap()->getResults()->toArray();

        expect(array_map(static fn (ActionInterface $action): string => $action->getName(), $actions))
            ->toBe(['editor']);
    });

    test('a page limit is accepted, and OpenFGA v1.23.1 answers with every result and no page', function (): void {
        $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            writes: tuples(
                tuple('user:carol', 'viewer', 'document:roadmap'),
                tuple('user:anne', 'viewer', 'document:budget'),
            ),
        )->rethrow();

        $subjects = $this->client->authZen()->searchSubjects(
            store: $this->storeId,
            resource: $this->roadmap,
            action: $this->viewer,
            subject: new SubjectFilter('user'),
            pageLimit: 1,
        )->rethrow()->unwrap();

        $resources = $this->client->authZen()->searchResources(
            store: $this->storeId,
            subject: new Subject('user', 'anne'),
            action: $this->viewer,
            resource: new ResourceFilter('document'),
            pageLimit: 1,
        )->rethrow()->unwrap();

        expect($subjects->getPage())->toBeNull();
        expect(array_map(
            static fn (SubjectInterface $subject): string => $subject->getId(),
            $subjects->getResults()->toArray(),
        ))->toEqualCanonicalizing(['anne', 'carol']);
        expect($resources->getPage())->toBeNull();
        expect(array_map(
            static fn (ResourceInterface $resource): string => $resource->getId(),
            $resources->getResults()->toArray(),
        ))->toEqualCanonicalizing(['budget', 'roadmap']);
    });

    test('configuration() describes the store\'s Policy Decision Point', function (): void {
        $configuration = $this->client->authZen()->configuration(store: $this->storeId)->rethrow()->unwrap();

        expect($configuration->getPolicyDecisionPoint())->toBeString()->not->toBeEmpty();
        expect($configuration->getAccessEvaluationEndpoint())
            ->toBeString()
            ->toEndWith('/stores/' . $this->storeId . '/access/v1/evaluation');
        expect($configuration->getAccessEvaluationsEndpoint())->toEndWith('/access/v1/evaluations');
        expect($configuration->getSearchSubjectEndpoint())->toEndWith('/access/v1/search/subject');
        expect($configuration->getSearchResourceEndpoint())->toEndWith('/access/v1/search/resource');
        expect($configuration->getSearchActionEndpoint())->toEndWith('/access/v1/search/action');
        expect($configuration->getSignedMetadata())->toBeNull();
    });

    test('a call pinned to a model sends its ID and answers from that model', function (): void {
        $result = $this->client->authZen()->evaluate(
            store: $this->storeId,
            subject: new Subject('user', 'anne'),
            action: $this->viewer,
            resource: $this->roadmap,
            model: $this->modelId,
        )->rethrow()->unwrap();

        expect($result->getDecision())->toBeTrue();
        expect($this->client->getLastRequest()?->getHeaderLine('Openfga-Authorization-Model-Id'))
            ->toBe($this->modelId);
    });

    test('every query honours a pinned model and fails for one the store does not have', function (): void {
        $missingModel = '01JZZZZZZZZZZZZZZZZZZZZZZZ';
        $anne = new Subject('user', 'anne');
        $authZen = $this->client->authZen();
        $store = $this->storeId;
        $calls = [
            'evaluate' => static fn (): ResultInterface => $authZen->evaluate(
                store: $store,
                subject: $anne,
                action: new Action('viewer'),
                resource: new Resource('document', 'roadmap'),
                model: $missingModel,
            ),
            'evaluations' => static fn (): ResultInterface => $authZen->evaluations(
                store: $store,
                evaluations: new EvaluationItems([new EvaluationItem(action: new Action('viewer'))]),
                subject: $anne,
                resource: new Resource('document', 'roadmap'),
                model: $missingModel,
            ),
            'searchSubjects' => static fn (): ResultInterface => $authZen->searchSubjects(
                store: $store,
                resource: new Resource('document', 'roadmap'),
                action: new Action('viewer'),
                subject: new SubjectFilter('user'),
                model: $missingModel,
            ),
            'searchResources' => static fn (): ResultInterface => $authZen->searchResources(
                store: $store,
                subject: $anne,
                action: new Action('viewer'),
                resource: new ResourceFilter('document'),
                model: $missingModel,
            ),
            'searchActions' => static fn (): ResultInterface => $authZen->searchActions(
                store: $store,
                subject: $anne,
                resource: new Resource('document', 'roadmap'),
                model: $missingModel,
            ),
        ];

        foreach ($calls as $method => $call) {
            $result = $call();

            expect($result)->toBeInstanceOf(FailureInterface::class, $method);
            expect($result->err())->toBeInstanceOf(NetworkException::class, $method);
            expect($result->err()->kind())->toBe(NetworkError::Invalid, $method);
            expect((string) $result->err()->response()?->getBody())->toContain('authorization_model_not_found');
            expect($this->client->getLastRequest()?->getHeaderLine('Openfga-Authorization-Model-Id'))
                ->toBe($missingModel, $method);
        }
    });

    test('a store the AuthZEN server does not have fails as invalid, not as an undefined endpoint', function (): void {
        $unknownStore = '01JYYYYYYYYYYYYYYYYYYYYYYY';

        $evaluation = $this->client->authZen()->evaluate(
            store: $unknownStore,
            subject: new Subject('user', 'anne'),
            action: $this->viewer,
            resource: $this->roadmap,
        );
        $configuration = $this->client->authZen()->configuration(store: $unknownStore);

        expect($evaluation)->toBeInstanceOf(FailureInterface::class);
        expect($evaluation->err())->toBeInstanceOf(NetworkException::class);
        expect($evaluation->err()->kind())->toBe(NetworkError::Invalid);
        expect($configuration)->toBeInstanceOf(SuccessInterface::class);
        expect($configuration->unwrap()->getAccessEvaluationEndpoint())
            ->toEndWith('/stores/' . $unknownStore . '/access/v1/evaluation');
    });

    test('a server without AuthZEN enabled fails with an undefined endpoint', function (): void {
        $stock = new Client(url: getOpenFgaUrl());
        $stockStoreId = $stock->createStore(name: 'authzen-stock-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        try {
            $evaluation = $stock->authZen()->evaluate(
                store: $stockStoreId,
                subject: new Subject('user', 'anne'),
                action: $this->viewer,
                resource: $this->roadmap,
            );
            $configuration = $stock->authZen()->configuration(store: $stockStoreId);
        } finally {
            $stock->deleteStore(store: $stockStoreId);
        }

        expect($evaluation)->toBeInstanceOf(FailureInterface::class);
        expect($evaluation->err())->toBeInstanceOf(NetworkException::class);
        expect($evaluation->err()->kind())->toBe(NetworkError::UndefinedEndpoint);
        expect($configuration)->toBeInstanceOf(FailureInterface::class);
        expect($configuration->err())->toBeInstanceOf(NetworkException::class);
        expect($configuration->err()->kind())->toBe(NetworkError::UndefinedEndpoint);
    });
});
