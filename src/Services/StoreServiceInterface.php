<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use OpenFGA\Results\{FailureInterface, SuccessInterface};

/**
 * Service interface for high-level store operations.
 *
 * This interface provides a business-focused abstraction over store management,
 * offering convenience methods and enhanced validation beyond basic CRUD operations.
 * It simplifies common store workflows while maintaining the Result pattern for
 * consistent error handling across the SDK.
 *
 * @see https://openfga.dev/docs/api#/Stores Store management documentation
 */
interface StoreServiceInterface
{
    /**
     * Creates a new store with validation.
     *
     * This method creates a new OpenFGA store after validating the provided name.
     * Whitespace around the name is removed. A name that is then empty, or longer than
     * 256 characters, returns a Failure and sends nothing.
     *
     * @param  string                            $name The name for the new store, up to 256 characters
     * @return FailureInterface|SuccessInterface Success containing the created Store, or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Stores/CreateStore Create Store API reference
     */
    public function createStore(string $name): FailureInterface | SuccessInterface;

    /**
     * Deletes a store with optional confirmation.
     *
     * This method deletes a store after optionally verifying it exists first.
     * When confirmation is enabled, it provides clearer error messages if the
     * store doesn't exist, preventing confusion about failed delete operations.
     *
     * @param  string                            $storeId       The ID of the store to delete
     * @param  bool                              $confirmExists Whether to verify the store exists before deletion
     * @return FailureInterface|SuccessInterface Success with null value, or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Stores/DeleteStore Delete Store API reference
     */
    public function deleteStore(string $storeId, bool $confirmExists = true): FailureInterface | SuccessInterface;

    /**
     * Finds a store by ID with enhanced error handling.
     *
     * This method retrieves a store by its ID. When the server says that the store does not
     * exist, the error's message names the store ID. Any other failure is returned as it is.
     *
     * @param  string                            $storeId The ID of the store to find
     * @return FailureInterface|SuccessInterface Success with the GetStoreResponse, or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Stores/GetStore Get Store API reference
     */
    public function findStore(string $storeId): FailureInterface | SuccessInterface;

    /**
     * Finds stores by name pattern.
     *
     * This method searches for stores whose whole name matches a shell-style pattern, ignoring
     * case. In the pattern, `*` matches any text, `?` one character, and `[ab]` one of the
     * characters listed. It's useful for finding stores in multi-tenant scenarios or when
     * working with naming conventions.
     *
     * It reads every store and compares the names itself, so `$maxItems` limits what is returned,
     * not what is read. To find a store by its exact name, pass the name to listStores() instead.
     *
     * @param  string                            $pattern  The name pattern to match (for example 'acme-*')
     * @param  int|null                          $maxItems Maximum number of matching stores to return
     * @return FailureInterface|SuccessInterface Success containing Stores collection of matches, or Failure with error details
     */
    public function findStoresByName(string $pattern, ?int $maxItems = null): FailureInterface | SuccessInterface;

    /**
     * Gets an existing store or creates a new one with the given name.
     *
     * This convenience method first attempts to find a store by name among existing
     * stores. If no store with the given name exists, it creates a new one. This is
     * useful for idempotent store setup in development or testing scenarios.
     *
     * The name must match exactly, after whitespace around the one you pass is removed. This
     * method lists all stores to find it, which may be inefficient with large numbers of stores.
     * Two calls at the same time can each create a store, because OpenFGA allows equal names.
     *
     * @param  string                            $name The name of the store to find or create
     * @return FailureInterface|SuccessInterface Success containing the Store (existing or new), or Failure with error details
     */
    public function getOrCreateStore(string $name): FailureInterface | SuccessInterface;

    /**
     * Lists all stores with simplified pagination.
     *
     * This method retrieves all accessible stores, automatically handling pagination
     * to return a complete collection. It abstracts away the complexity of dealing
     * with continuation tokens for most use cases.
     *
     * Pass `$maxItems` to stop after that many stores. Each page then asks only for what is still needed,
     * at most 100 stores, and the collection never holds more than `$maxItems`, even when the server sends more.
     *
     * When the server returns a continuation token it already returned in the same listing,
     * or 100 pages in a row that carry a token but no stores, the listing cannot finish, so this returns a Failure holding a NetworkException
     * (NetworkError::Unexpected) instead of requesting the same pages again.
     *
     * @param  int|null                          $maxItems The most stores to return (for example 100), or null for all; a
     *                                                     value below 1 returns an empty collection and sends nothing
     * @return FailureInterface|SuccessInterface Success containing Stores collection, or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Stores/ListStores List Stores API reference
     */
    public function listAllStores(?int $maxItems = null): FailureInterface | SuccessInterface;

    /**
     * Lists one page of stores.
     *
     * To get the next page, call it again with the continuation token of the response, until that
     * token is null or empty. listAllStores() follows the pages for you.
     *
     * A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.
     *
     * @param  string|null                       $continuationToken Token from previous response to get next page
     * @param  int|null                          $pageSize          Maximum number of stores per page, from 1 to 100
     * @param  string|null                       $name              Return only the stores with exactly this name
     * @return FailureInterface|SuccessInterface Success with the ListStoresResponse, or Failure with error details
     *
     * @see https://openfga.dev/docs/api#/Stores/ListStores List Stores API reference
     */
    public function listStores(
        ?string $continuationToken = null,
        ?int $pageSize = null,
        ?string $name = null,
    ): FailureInterface | SuccessInterface;
}
