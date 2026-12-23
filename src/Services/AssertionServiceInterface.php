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
 * - Replace a model's assertions, or clear them
 * - Check that assertions are complete before you write them
 * - Run assertions and report which ones hold, and which relations they cover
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
 * $assertions = $assertionService->readAssertions($modelId)->unwrap()->getAssertions();
 *
 * // Replace them with new assertions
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
     * compared with what the assertion expects. Without `$assertions`, the service reads the assertions
     * stored for the model, with one request, and runs those, so one call tests a model. The checks go
     * out as batch checks of at most 50 assertions per request, so a suite of 120 assertions costs three
     * requests.
     *
     * The Success holds an array with `total`, `passed`, `failed`, `success_rate` (the percentage
     * that passed, rounded to two decimals) and `results`. `results` is keyed `assertion_0`,
     * `assertion_1` and so on, in the order the collection yields the assertions, and each entry holds
     * `assertion`, `expected`, `actual` (the server's answer, or `null` when it gave none), `passed`
     * and `error`. `error` is the server's message for that assertion, the server's error as JSON when
     * it carries no message, or a note that the server returned no result; otherwise it is `null`. Text
     * from the server is cut to 8 KiB and its control characters are escaped, so a line break reads `%0A`. An
     * assertion passes only when it has no error and `actual` equals `expected`. Because
     * `success_rate` is rounded, a large suite can read `100.0` while `failed` is not 0; test
     * `failed === 0` to know that every assertion passed.
     *
     * These failures send no check, and are found in this order: a service without an authorization
     * service is a ClientError::Configuration failure; a service without a store ID is a
     * ClientError::Validation failure, and neither of these reads the stored assertions; without
     * `$assertions`, a read of the stored assertions that fails is returned as it is, and a repository
     * that answers it with anything but a ReadAssertionsResponseInterface is a
     * ClientError::Serialization failure; then an empty `$assertions` collection and a model with no
     * stored assertions are each a ClientError::Validation failure, each with its own message. A
     * request that fails ends the run, and its Failure is returned as the result of the whole call.
     *
     * @param  string                            $authorizationModelId The authorization model to test, for example
     *                                                                 '01HVMMBCMGZNT3SED4Z17ECXCA'
     * @param  AssertionsInterface|null          $assertions           The assertions to run, or null to run
     *                                                                 the ones stored for the model
     * @return FailureInterface|SuccessInterface Success with the counts and each assertion's result, or Failure
     *                                           with error details
     *
     * @see https://openfga.dev/docs/api#/Relationship%20Queries/BatchCheck
     */
    public function executeAssertions(
        string $authorizationModelId,
        ?AssertionsInterface $assertions = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Report which types and relations a model's assertions cover.
     *
     * Use this to find the parts of an authorization model your assertions never test. It reads the model's
     * assertions and lists the object types and relations they exercise, without running them; use
     * executeAssertions() to see whether they pass.
     *
     * The Success holds an array with `total_assertions`, `store_id`, `model_id`, `last_updated` and
     * `coverage_metrics`. `coverage_metrics` holds `types_covered` (the assertions' object types, such as
     * `document`), `relations_covered` (each `<type>#<relation>` they check, such as `document#viewer`), both
     * sorted and listed once, and `coverage_percentage`: the share of the relations the model defines that the
     * assertions check, rounded to two decimals, or `0.0` for a model that defines no relation. A relation the
     * assertions check but the model does not define is listed in `relations_covered` and not counted.
     *
     * `coverage_percentage` costs one more request, to read the model, and is `null` when the service has no
     * model repository. `last_updated` is always `null`, because OpenFGA does not report when assertions
     * were written.
     *
     * A model with no stored assertions reports `total_assertions` 0 and empty lists. For a service built
     * with a store ID, a store other than that one is a ClientError::Validation failure, and nothing is read;
     * a service built without a store ID does not check the store. A failed read of the assertions or of the
     * model is returned as it is. A repository that answers with anything but a ReadAssertionsResponseInterface
     * or a GetAuthorizationModelResponseInterface, or a model read that holds no model, is a
     * ClientError::Serialization failure.
     *
     * @param  StoreInterface|string             $store                The store the model belongs to, for example
     *                                                                 '01HVMMBCMGZNT3SED4Z17ECXCA'
     * @param  string                            $authorizationModelId The authorization model whose assertions to
     *                                                                 analyze, for example '01HVMMBCMGZNT3SED4Z17ECXCA'
     * @return FailureInterface|SuccessInterface Success with the coverage statistics, or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Assertions/ReadAssertions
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
     * @return FailureInterface|SuccessInterface Success with the ReadAssertionsResponseInterface, or Failure with error
     *                                           details
     */
    public function readAssertions(
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Check that assertions are complete, without a request.
     *
     * Refuses an empty collection, and an assertion with an empty user, relation or object. It does not
     * read the model, so an assertion that names a type or relation the model does not define passes
     * here; the server refuses it when you write it.
     *
     * @param  AssertionsInterface               $assertions           The assertions to validate
     * @param  string                            $authorizationModelId The authorization model they are for; not read
     * @return FailureInterface|SuccessInterface Success with true, or Failure with the first mistake found
     */
    public function validateAssertions(
        AssertionsInterface $assertions,
        string $authorizationModelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Write assertions to an authorization model.
     *
     * Replaces every assertion stored for the specified authorization model with
     * these. To add one, read the stored assertions first and write them all. An
     * empty collection returns a Failure; use clearAssertions() to remove them all.
     *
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
