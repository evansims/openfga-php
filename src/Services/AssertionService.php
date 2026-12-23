<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use const JSON_FORCE_OBJECT;
use const JSON_THROW_ON_ERROR;
use const SORT_STRING;

use InvalidArgumentException;
use JsonException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable, ErrorText};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{
    AssertionInterface,
    AuthorizationModelInterface,
    BatchCheckItem,
    BatchCheckSingleResultInterface,
    CheckErrorInterface,
    StoreInterface,
    TupleKey,
};
use OpenFGA\Models\Collections\{Assertions, AssertionsInterface, BatchCheckItems};
use OpenFGA\Repositories\{AssertionRepositoryInterface, ModelRepositoryInterface};
use OpenFGA\Responses\{
    BatchCheckResponseInterface,
    GetAuthorizationModelResponseInterface,
    ReadAssertionsResponseInterface,
};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;
use Throwable;

use function array_chunk;
use function array_intersect;
use function array_keys;
use function array_unique;
use function count;
use function explode;
use function is_string;
use function json_encode;
use function round;
use function sort;

/**
 * Service implementation for managing OpenFGA authorization model assertions.
 *
 * Provides business-focused operations for working with assertions,
 * which are test cases that validate the behavior of authorization models.
 * This service abstracts the underlying repository implementation and adds
 * value through validation, convenience methods, and enhanced error handling.
 *
 * @see AssertionServiceInterface Service interface
 * @see AssertionRepositoryInterface Underlying repository
 */
final readonly class AssertionService implements AssertionServiceInterface
{
    private const int BATCH_SIZE = 50;

    /**
     * Create a new assertion service instance.
     *
     * @param AssertionRepositoryInterface       $assertionRepository  Repository for assertion data access
     * @param Language                           $language             Language for error messages
     * @param AuthorizationServiceInterface|null $authorizationService Service that runs the checks executeAssertions()
     *                                                                 sends; without it executeAssertions() fails
     * @param string|null                        $storeId              The store the assertions are checked against,
     *                                                                 for example '01HV...'
     * @param ModelRepositoryInterface|null      $modelRepository      Repository getAssertionStatistics() reads the
     *                                                                 model from; without it coverage is not computed
     */
    public function __construct(
        private AssertionRepositoryInterface $assertionRepository,
        private Language $language = Language::English,
        private ?AuthorizationServiceInterface $authorizationService = null,
        private ?string $storeId = null,
        private ?ModelRepositoryInterface $modelRepository = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function clearAssertions(
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface {
        try {
            // Clear all assertions by writing an empty collection
            return $this->assertionRepository->write($authorizationModelId, new Assertions([]));
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function executeAssertions(
        string $authorizationModelId,
        ?AssertionsInterface $assertions = null,
    ): FailureInterface | SuccessInterface {
        try {
            $authorizationService = $this->authorizationService;

            if (! $authorizationService instanceof AuthorizationServiceInterface) {
                $message = Translator::trans(Messages::SERVICE_AUTHORIZATION_NOT_AVAILABLE, [], $this->language);

                throw ClientError::Configuration->exception(context: ['message' => $message]);
            }

            $storeId = $this->storeId;

            if (null === $storeId || '' === $storeId) {
                $message = Translator::trans(Messages::REQUEST_STORE_ID_EMPTY, [], $this->language);

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }

            $toRun = $assertions ?? $this->storedAssertions($authorizationModelId);

            if ($toRun instanceof FailureInterface) {
                return $toRun;
            }

            if (0 === $toRun->count()) {
                $message = null !== $assertions
                    ? Translator::trans(Messages::ASSERTIONS_EMPTY_COLLECTION, [], $this->language)
                    : Translator::trans(
                        Messages::ASSERTIONS_NONE_STORED,
                        ['model_id' => $authorizationModelId],
                        $this->language,
                    );

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }

            $pending = [];
            $index = 0;

            foreach ($toRun as $assertion) {
                $pending['assertion_' . $index] = $assertion;
                ++$index;
            }

            $results = [];
            $passed = 0;

            foreach (array_chunk($pending, self::BATCH_SIZE, true) as $batch) {
                $checks = [];

                foreach ($batch as $correlationId => $assertion) {
                    $checks[] = $this->checkFor($correlationId, $assertion);
                }

                $result = $authorizationService->batchCheck(
                    $storeId,
                    $authorizationModelId,
                    new BatchCheckItems($checks),
                );

                if ($result instanceof FailureInterface) {
                    return $result;
                }

                $response = $result->val();

                if (! $response instanceof BatchCheckResponseInterface) {
                    throw $this->unexpectedResponse();
                }

                foreach ($batch as $correlationId => $assertion) {
                    $outcome = $this->outcomeOf($assertion, $response->getResultForCorrelationId($correlationId));
                    $results[$correlationId] = $outcome;

                    if ($outcome['passed']) {
                        ++$passed;
                    }
                }
            }

            $total = count($results);

            return new Success([
                'total' => $total,
                'passed' => $passed,
                'failed' => $total - $passed,
                'success_rate' => round(100 * $passed / $total, 2),
                'results' => $results,
            ]);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAssertionStatistics(
        StoreInterface | string $store,
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface {
        try {
            $storeId = is_string($store) ? $store : $store->getId();

            if (null !== $this->storeId && $this->storeId !== $storeId) {
                $message = Translator::trans(
                    Messages::MODEL_STORE_MISMATCH,
                    ['expected' => $this->storeId, 'actual' => $storeId],
                    $this->language,
                );

                throw ClientError::Validation->exception(context: ['message' => $message]);
            }

            $assertions = $this->storedAssertions($authorizationModelId);

            if ($assertions instanceof FailureInterface) {
                return $assertions;
            }

            $types = [];
            $relations = [];

            foreach ($assertions as $assertion) {
                $tupleKey = $assertion->getTupleKey();
                $type = explode(':', $tupleKey->getObject(), 2)[0];
                $types[] = $type;
                $relations[] = $type . '#' . $tupleKey->getRelation();
            }

            $relations = $this->sortedDistinct($relations);
            $coverage = null;
            $modelRepository = $this->modelRepository;

            if ($modelRepository instanceof ModelRepositoryInterface) {
                $modelResult = $modelRepository->get($authorizationModelId);

                if ($modelResult instanceof FailureInterface) {
                    return $modelResult;
                }

                $modelResponse = $modelResult->val();

                if (! $modelResponse instanceof GetAuthorizationModelResponseInterface) {
                    throw $this->unexpectedResponse();
                }

                $model = $modelResponse->getModel();

                if (! $model instanceof AuthorizationModelInterface) {
                    throw $this->unexpectedResponse();
                }

                $defined = $this->relationsDefinedBy($model);
                $coverage = [] === $defined
                    ? 0.0
                    : round(100 * count(array_intersect($relations, $defined)) / count($defined), 2);
            }

            return new Success([
                'total_assertions' => $assertions->count(),
                'store_id' => $storeId,
                'model_id' => $authorizationModelId,
                'last_updated' => null,
                'coverage_metrics' => [
                    'types_covered' => $this->sortedDistinct($types),
                    'relations_covered' => $relations,
                    'coverage_percentage' => $coverage,
                ],
            ]);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function readAssertions(
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface {
        try {
            // Delegate to repository for actual retrieval
            return $this->assertionRepository->read($authorizationModelId);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function validateAssertions(
        AssertionsInterface $assertions,
        string $authorizationModelId,
    ): Failure | Success | SuccessInterface {
        try {
            // Basic validation
            if (0 === $assertions->count()) {
                throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::ASSERTIONS_EMPTY_COLLECTION, [], $this->language), ]);
            }

            // Validate each assertion
            foreach ($assertions as $assertion) {
                // Check that assertion has required components
                $tupleKey = $assertion->getTupleKey();

                if ('' === $tupleKey->getUser() || '' === $tupleKey->getRelation() || '' === $tupleKey->getObject()) {
                    throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::ASSERTIONS_INVALID_TUPLE_KEY, [], $this->language), ]);
                }

                // Additional validation could be added here:
                // - Check that types/relations exist in the authorization model
                // - Validate user/object format
                // - Check expectation is boolean
            }

            return new Success(true);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function writeAssertions(
        string $authorizationModelId,
        AssertionsInterface $assertions,
    ): FailureInterface | SuccessInterface {
        try {
            // Validate assertions first
            $validationResult = $this->validateAssertions($assertions, $authorizationModelId);

            if ($validationResult instanceof FailureInterface) {
                return $validationResult;
            }

            // Delegate to repository for actual write
            return $this->assertionRepository->write($authorizationModelId, $assertions);
        } catch (Throwable $throwable) {
            return new Failure($throwable);
        }
    }

    /**
     * Turn an assertion into the batch check item that asks the server about it.
     *
     * The item checks the assertion's user, relation and object with its contextual tuples, and with its
     * context as an object; an assertion without context sends none.
     *
     * @param string             $correlationId The ID that ties the server's answer to the assertion, for example
     *                                          'assertion_0'
     * @param AssertionInterface $assertion     The assertion to check
     *
     * @throws ClientThrowable          If the tuple key or the correlation ID is invalid
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return BatchCheckItem The item to send in the batch check
     */
    private function checkFor(string $correlationId, AssertionInterface $assertion): BatchCheckItem
    {
        $tupleKey = $assertion->getTupleKey();
        $context = $assertion->getContext();

        return new BatchCheckItem(
            tupleKey: new TupleKey($tupleKey->getUser(), $tupleKey->getRelation(), $tupleKey->getObject()),
            correlationId: $correlationId,
            contextualTuples: $assertion->getContextualTuples(),
            context: null === $context ? null : (object) $context,
        );
    }

    /**
     * Describe an error the server reported for one assertion.
     *
     * Assertion runners print the description, so its control characters are escaped and it is cut to 8 KiB.
     *
     * @param CheckErrorInterface $error The error the server returned, for example
     *                                   new CheckError(inputError: 'validation_error')
     *
     * @throws JsonException If the error cannot be encoded as JSON
     *
     * @return string The error's message when it is a non-empty string, otherwise the error as a JSON
     *                object, either at most 8 KiB
     */
    private function describeError(CheckErrorInterface $error): string
    {
        $message = $error->getMessage();

        if (null !== $message && '' !== $message) {
            return ErrorText::cut($message);
        }

        return ErrorText::cut(json_encode($error, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT));
    }

    /**
     * Compare what the server answered for an assertion with what the assertion expects.
     *
     * An assertion with an error never passes. The error is the server's own, or a note that the
     * server returned nothing for the assertion when there is no result or the result holds neither
     * an answer nor an error.
     *
     * @param AssertionInterface                   $assertion The assertion that was checked
     * @param BatchCheckSingleResultInterface|null $result    The server's answer for it, if any
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws JsonException            If the server's error cannot be encoded as JSON
     *
     * @return array{
     *     assertion: AssertionInterface,
     *     expected: bool,
     *     actual: bool|null,
     *     passed: bool,
     *     error: string|null,
     * }
     */
    private function outcomeOf(AssertionInterface $assertion, ?BatchCheckSingleResultInterface $result): array
    {
        $expected = $assertion->getExpectation();
        $actual = $result?->getAllowed();
        $serverError = $result?->getError();
        $error = null;

        if (null !== $serverError) {
            $error = $this->describeError($serverError);
        } elseif (null === $actual) {
            $error = Translator::trans(Messages::ASSERTIONS_RESULT_MISSING, [], $this->language);
        }

        return [
            'assertion' => $assertion,
            'expected' => $expected,
            'actual' => $actual,
            'passed' => null === $error && $actual === $expected,
            'error' => $error,
        ];
    }

    /**
     * List every relation an authorization model defines, as `<type>#<relation>`.
     *
     * A type without relations, such as `user` in most models, contributes nothing.
     *
     * @param  AuthorizationModelInterface $model The model to read, for example one with `document` defining
     *                                            `owner` and `viewer`
     * @return list<string>                The model's relations, for example ['document#owner', 'document#viewer']
     */
    private function relationsDefinedBy(AuthorizationModelInterface $model): array
    {
        $defined = [];

        foreach ($model->getTypeDefinitions() as $typeDefinition) {
            $relations = $typeDefinition->getRelations();

            if (null === $relations) {
                continue;
            }

            foreach (array_keys($relations->toArray()) as $relation) {
                $defined[] = $typeDefinition->getType() . '#' . $relation;
            }
        }

        return $defined;
    }

    /**
     * Remove repeated values and sort what is left as strings.
     *
     * @param  list<string> $values The values to sort, for example ['folder', 'document', 'folder']
     * @return list<string> Each value once, sorted, for example ['document', 'folder']
     */
    private function sortedDistinct(array $values): array
    {
        $distinct = array_unique($values);
        sort($distinct, SORT_STRING);

        return $distinct;
    }

    /**
     * Read the assertions stored for an authorization model.
     *
     * A read whose response holds no collection counts as a model with no assertions.
     *
     * @param string $authorizationModelId The authorization model whose assertions to read, for example
     *                                     '01HVMMBCMGZNT3SED4Z17ECXCA'
     *
     * @throws ClientThrowable          If the repository answers with anything but a ReadAssertionsResponseInterface
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return AssertionsInterface|FailureInterface The stored assertions, or the failed read as it is
     */
    private function storedAssertions(string $authorizationModelId): AssertionsInterface | FailureInterface
    {
        $result = $this->assertionRepository->read($authorizationModelId);

        if ($result instanceof FailureInterface) {
            return $result;
        }

        $response = $result->val();

        if (! $response instanceof ReadAssertionsResponseInterface) {
            throw $this->unexpectedResponse();
        }

        return $response->getAssertions() ?? new Assertions([]);
    }

    /**
     * Build the error for a value that is not the response the service expected.
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return ClientThrowable A ClientError::Serialization exception with the RESPONSE_UNEXPECTED_TYPE message
     */
    private function unexpectedResponse(): ClientThrowable
    {
        $message = Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE, [], $this->language);

        return ClientError::Serialization->exception(context: ['message' => $message]);
    }
}
