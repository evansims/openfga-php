<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\Collections\Assertions;
use OpenFGA\Models\Collections\{AssertionsInterface};
use OpenFGA\Models\{StoreInterface};
use OpenFGA\Repositories\AssertionRepositoryInterface;
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;
use Throwable;

use function is_string;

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
    /**
     * Create a new assertion service instance.
     *
     * @param AssertionRepositoryInterface $assertionRepository Repository for assertion data access
     * @param Language                     $language            Language for error messages
     */
    public function __construct(
        private AssertionRepositoryInterface $assertionRepository,
        private Language $language = Language::English,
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
     *
     * @deprecated 1.7.0 Never implemented; removed in 2.0.
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    #[Override]
    public function executeAssertions(
        string $authorizationModelId,
        AssertionsInterface $assertions,
    ): FailureInterface | SuccessInterface {
        return $this->notImplemented('AssertionService::executeAssertions');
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
            // Read current assertions
            $assertionsResult = $this->assertionRepository->read($authorizationModelId);

            if ($assertionsResult instanceof FailureInterface) {
                return $assertionsResult;
            }

            /** @var AssertionsInterface $assertions */
            $assertions = $assertionsResult->unwrap();

            // Generate statistics
            $statistics = [
                'total_assertions' => $assertions->count(),
                'store_id' => is_string($store) ? $store : $store->getId(),
                'model_id' => $authorizationModelId,
                'last_updated' => null, // Would be populated from actual data
                'coverage_metrics' => [
                    'types_covered' => [], // Would analyze assertion coverage
                    'relations_covered' => [],
                    'coverage_percentage' => 0,
                ],
            ];

            return new Success($statistics);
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
     * Build the failure that every method this service never implemented returns.
     *
     * The failure carries a ClientException of kind ClientError::NotImplemented whose message names
     * the method. Nothing is sent to the server.
     *
     * @param string $method The method that was called, for example 'AssertionService::executeAssertions'
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return Failure A Failure holding a ClientError::NotImplemented exception
     */
    private function notImplemented(string $method): Failure
    {
        $message = Translator::trans(Messages::SERVICE_METHOD_NOT_IMPLEMENTED, ['method' => $method], $this->language);

        return new Failure(ClientError::NotImplemented->exception(context: [
            'message' => $message,
            'method' => $method,
        ]));
    }
}
