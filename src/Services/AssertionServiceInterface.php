<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use OpenFGA\Models\Collections\AssertionsInterface;
use OpenFGA\Models\StoreInterface;
use OpenFGA\Results\{FailureInterface, SuccessInterface};

/**
 * Service interface for managing OpenFGA authorization model assertions.
 *
 * This service provides business-focused operations for working with assertions,
 * which are test cases that validate the behavior of authorization models.
 * Assertions help ensure that your authorization model works as expected by
 * defining specific scenarios and their expected outcomes.
 *
 * ## Core Operations
 *
 * The service supports assertion management with enhanced functionality:
 * - Read existing assertions from authorization models
 * - Write new assertions to validate model behavior
 * - Validate assertion syntax and logic
 * - Batch operations for managing multiple assertions
 *
 * ## Assertion Validation
 *
 * Assertions define test cases like:
 * - "user:anne should have reader access to document:budget-2024"
 * - "user:bob should NOT have admin access to folder:public"
 * - "group:finance#member should have write access to report:quarterly"
 *
 * ## Usage Example
 *
 * ```php
 * $assertionService = new AssertionService(
 *     assertionRepository: $assertionRepository,
 *     authorizationService: $authorizationService,
 *     storeId: $storeId,
 * );
 *
 * // Read existing assertions
 * $assertions = $assertionService->readAssertions($modelId)->unwrap();
 *
 * // Write new assertions
 * $newAssertions = new Assertions([
 *     new Assertion(
 *         new AssertionTupleKey('user:anne', 'reader', 'document:budget'),
 *         true // expected result
 *     )
 * ]);
 *
 * $assertionService->writeAssertions($modelId, $newAssertions)->unwrap();
 *
 * // Run them against the model
 * $report = $assertionService->executeAssertions($modelId, $newAssertions)->unwrap();
 *
 * echo "{$report['passed']} of {$report['total']} assertions passed\n";
 * ```
 *
 * @see AssertionInterface Individual assertion representation
 * @see AuthorizationModelInterface Model containing assertions
 */
interface AssertionServiceInterface
{
    /**
     * Clear all assertions from an authorization model.
     *
     * Removes all test assertions from the specified authorization model.
     * This is useful when completely restructuring test cases or during
     * development iterations.
     *
     * @param  string                            $authorizationModelId The authorization model to clear
     * @return FailureInterface|SuccessInterface Success if cleared, or Failure with error details
     */
    public function clearAssertions(
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Run assertions against an authorization model and report which ones hold.
     *
     * Use this to test a model before you rely on it: each assertion is checked against the store the
     * service was built for, with the assertion's contextual tuples and context, and its answer is
     * compared with what the assertion expects. The checks go out as batch checks of at most 50
     * assertions per request, so a suite of 120 assertions costs three requests.
     *
     * The Success holds an array with `total`, `passed`, `failed`, `success_rate` (the percentage
     * that passed, rounded to two decimals) and `results`. `results` is keyed `assertion_0`,
     * `assertion_1` and so on, in the order the collection yields the assertions, and each entry holds
     * `assertion`, `expected`, `actual` (the server's answer, or `null` when it gave none), `passed`
     * and `error`. `error` is the server's message for that assertion, the server's error as JSON when
     * it carries no message, or a note that the server returned no result; otherwise it is `null`. An
     * assertion passes only when it has no error and `actual` equals `expected`.
     *
     * Three failures send nothing: an empty collection and a service without a store ID are
     * ClientError::Validation failures, and a service without an authorization service is a
     * ClientError::Configuration failure. A request that fails ends the run, and its Failure is
     * returned as the result of the whole call.
     *
     * @param  string                            $authorizationModelId The authorization model to test, for example
     *                                                                 '01HVMMBCMGZNT3SED4Z17ECXCA'
     * @param  AssertionsInterface               $assertions           The assertions to run
     * @return FailureInterface|SuccessInterface Success with the counts and each assertion's result, or Failure
     *                                           with error details
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     */
    public function executeAssertions(
        string $authorizationModelId,
        AssertionsInterface $assertions,
    ): FailureInterface | SuccessInterface;

    /**
     * Get assertion execution statistics.
     *
     * Provides insights into assertion test results, including pass/fail counts,
     * execution times, and common failure patterns. Useful for monitoring
     * authorization model health and test coverage.
     *
     * @param  StoreInterface|string             $store                The store to analyze
     * @param  string                            $authorizationModelId The authorization model to analyze
     * @return FailureInterface|SuccessInterface Success with statistics, or Failure with error details
     */
    public function getAssertionStatistics(
        StoreInterface | string $store,
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Read assertions from an authorization model.
     *
     * Retrieves all test assertions defined in the specified authorization model.
     * Assertions validate that the model behaves correctly for specific scenarios.
     *
     * @param  string                            $authorizationModelId The authorization model ID containing assertions
     * @return FailureInterface|SuccessInterface Success with assertions collection, or Failure with error details
     */
    public function readAssertions(
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Validate assertion syntax and logic.
     *
     * Checks that assertions are properly formatted and reference valid
     * types and relations from the authorization model. This helps catch
     * errors before deploying assertions to production.
     *
     * @param  AssertionsInterface               $assertions           The assertions to validate
     * @param  string                            $authorizationModelId The authorization model to validate against
     * @return FailureInterface|SuccessInterface Success if valid, or Failure with validation errors
     */
    public function validateAssertions(
        AssertionsInterface $assertions,
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Write assertions to an authorization model.
     *
     * Updates the test assertions for the specified authorization model.
     * Assertions help validate that your authorization model works as expected
     * by defining specific test cases and their expected outcomes.
     *
     * @param  string                            $authorizationModelId The authorization model ID to update
     * @param  AssertionsInterface               $assertions           The assertions to write
     * @return FailureInterface|SuccessInterface Success if written, or Failure with error details
     */
    public function writeAssertions(
        string $authorizationModelId,
        AssertionsInterface $assertions,
    ): FailureInterface | SuccessInterface;
}
