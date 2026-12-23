<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Models\Collections\{ConditionsInterface, TypeDefinitionsInterface};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Results\{FailureInterface, SuccessInterface};

/**
 * Service interface for managing OpenFGA authorization models.
 *
 * This service provides business-focused operations for working with authorization
 * models, abstracting away the underlying repository implementation details and
 * providing enhanced functionality like validation, cloning, and convenience methods.
 *
 * Authorization models define the permission structure for your application,
 * including object types, relationships, and computation rules. Models are
 * immutable once created, ensuring consistent authorization behavior.
 *
 * ## Core Operations
 *
 * The service supports model management with enhanced functionality:
 * - Create models, refusing an empty or duplicated type before anything is sent
 * - Retrieve models by ID, and list them a page at a time
 * - Copy a model as a new model in the store the repository serves
 * - Find the latest model version automatically
 *
 * ## Usage Example
 *
 * ```php
 * $modelService = new ModelService($modelRepository);
 *
 * // Create a new model with validation
 * $result = $modelService->createModel(
 *     $typeDefinitions,
 *     $conditions
 * );
 *
 * // Get the latest model for a store
 * $latest = $modelService->getLatestModel($store)->unwrap();
 *
 * // Copy a model as a new model in the same store
 * $cloned = $modelService->cloneModel($modelId)->unwrap();
 * ```
 *
 * @see ModelRepositoryInterface Underlying repository for data access
 * @see AuthorizationModelInterface Model representation
 */
interface ModelServiceInterface
{
    /**
     * Clone an authorization model as a new model.
     *
     * Reads the model through the service's repository and creates a copy of its type
     * definitions, schema version and conditions through that same repository, so the
     * copy gets a new ID in the store that repository serves. To copy a model into
     * another store, read it here and create it with a service for that store.
     *
     * A repository failure is returned as it is. A read that does not answer with a
     * GetAuthorizationModelResponseInterface holding a model is a ClientError::Serialization
     * failure, and nothing is created.
     *
     * @param  string                            $modelId The ID of the model to clone
     * @return FailureInterface|SuccessInterface Success with what the repository's create() returns, or Failure
     */
    public function cloneModel(
        string $modelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Create a new authorization model with validation.
     *
     * Creates an immutable authorization model from the provided type definitions
     * and optional conditions. The type definitions first go through validateModel(), and
     * the server checks everything else.
     *
     * @param  TypeDefinitionsInterface          $typeDefinitions The type definitions for the model
     * @param  ConditionsInterface|null          $conditions      Optional conditions for attribute-based access control
     * @param  SchemaVersion                     $schemaVersion   The OpenFGA schema version to use
     * @return FailureInterface|SuccessInterface Success with the CreateAuthorizationModelResponseInterface, which holds
     *                                           the new model's ID, or Failure with validation/creation errors
     */
    public function createModel(
        TypeDefinitionsInterface $typeDefinitions,
        ?ConditionsInterface $conditions = null,
        SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    ): FailureInterface | SuccessInterface;

    /**
     * Find a specific authorization model by ID.
     *
     * Read a model back to inspect its types and relations. A failure is returned as the
     * repository gives it.
     *
     * @param  string                            $modelId The unique identifier of the model
     * @return FailureInterface|SuccessInterface Success with the repository's GetAuthorizationModelResponseInterface,
     *                                           or Failure with error details
     */
    public function findModel(
        string $modelId,
    ): FailureInterface | SuccessInterface;

    /**
     * Get the most recent authorization model for a store.
     *
     * Retrieves the latest model version, which is typically the active model
     * being used for authorization decisions. This is a convenience method that
     * avoids needing to list all models and manually find the newest one.
     *
     * A service built over an HttpModelRepository works with that repository's store
     * only: asking about another store returns a Failure and sends no request.
     *
     * @param  StoreInterface|string             $store The store to get the latest model from (for example 'store-1')
     * @return FailureInterface|SuccessInterface Success with the newest AuthorizationModelInterface, or Failure when
     *                                           the store has no models, is not the repository's, or the request fails
     */
    public function getLatestModel(
        StoreInterface | string $store,
    ): FailureInterface | SuccessInterface;

    /**
     * List one page of a store's authorization models, newest first.
     *
     * To get the next page, call it again with the continuation token of the response, until that
     * token is null or empty. The models() helper follows the pages for you.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server,
     * which returns 50 by default.
     *
     * @param  string|null                       $continuationToken Token from the previous page, or null for the first
     * @param  int|null                          $pageSize          Maximum number of models per page, from 1 to 100
     * @return FailureInterface|SuccessInterface Success with the ListAuthorizationModelsResponseInterface, or Failure
     *                                           with error details
     */
    public function listAllModels(
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Validate type definitions before creating a model.
     *
     * Catch two mistakes without a request: no type definitions at all, and two with the same type
     * name. Everything else, such as a relation that names an unknown type, is checked by the
     * server when you create the model.
     *
     * @param  TypeDefinitionsInterface          $typeDefinitions The type definitions to validate
     * @param  SchemaVersion                     $schemaVersion   The schema version of the model; it does not change what is checked
     * @return FailureInterface|SuccessInterface Success with true, or Failure with the first mistake found
     */
    public function validateModel(
        TypeDefinitionsInterface $typeDefinitions,
        SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    ): FailureInterface | SuccessInterface;
}
