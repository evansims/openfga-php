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
 * - Create models with comprehensive validation
 * - Retrieve models with improved error handling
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
 *     $store,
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
     * and optional conditions. The model is validated before creation to ensure
     * it conforms to OpenFGA's schema requirements.
     *
     * @param  TypeDefinitionsInterface          $typeDefinitions The type definitions for the model
     * @param  ConditionsInterface|null          $conditions      Optional conditions for attribute-based access control
     * @param  SchemaVersion                     $schemaVersion   The OpenFGA schema version to use
     * @return FailureInterface|SuccessInterface Success with the created model, or Failure with validation/creation errors
     */
    public function createModel(
        TypeDefinitionsInterface $typeDefinitions,
        ?ConditionsInterface $conditions = null,
        SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    ): FailureInterface | SuccessInterface;

    /**
     * Find a specific authorization model by ID.
     *
     * Retrieves a model with enhanced error handling, providing clear messages
     * when models are not found or other errors occur.
     *
     * @param  string                            $modelId The unique identifier of the model
     * @return FailureInterface|SuccessInterface Success with the repository's GetAuthorizationModelResponseInterface,
     *                                           or Failure with detailed error information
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
     * List all authorization models for a store.
     *
     * Retrieves all models with automatic pagination handling. This method
     * aggregates results across multiple pages up to the specified limit.
     *
     * @param  string|null                       $continuationToken Pagination token from a previous response
     * @param  int|null                          $pageSize          Maximum number of models to retrieve (null for server default)
     * @return FailureInterface|SuccessInterface Success with the models collection, or Failure with error details
     */
    public function listAllModels(
        ?string $continuationToken = null,
        ?int $pageSize = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Validate type definitions before creating a model.
     *
     * Performs validation on type definitions to catch errors before attempting
     * to create a model. This is useful for providing immediate feedback in
     * user interfaces or validation pipelines.
     *
     * @param  TypeDefinitionsInterface          $typeDefinitions The type definitions to validate
     * @param  SchemaVersion                     $schemaVersion   The schema version to validate against
     * @return FailureInterface|SuccessInterface Success if valid, or Failure with validation errors
     */
    public function validateModel(
        TypeDefinitionsInterface $typeDefinitions,
        SchemaVersion $schemaVersion = SchemaVersion::V1_1,
    ): FailureInterface | SuccessInterface;
}
