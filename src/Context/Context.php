<?php

declare(strict_types=1);

namespace OpenFGA\Context;

use Fiber;
use OpenFGA\ClientInterface;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use Override;
use RuntimeException;
use WeakMap;

/**
 * Ambient Context Manager.
 *
 * Provides Python-style context management for PHP, allowing functions
 * to access shared context without explicit parameter passing. This enables
 * a more ergonomic API where client, store, and model can be set once and
 * used implicitly by helper functions.
 *
 * Contexts support inheritance - child contexts automatically inherit values
 * from their parent context unless explicitly overridden. This allows for
 * flexible nesting where you can override just the pieces you need.
 *
 * Each Fiber keeps its own context, so concurrent Fibers never read or replace
 * each other's client, store or model. A Fiber that has not entered a context
 * of its own reads the context of the code outside any Fiber. A Fiber started
 * inside another Fiber's context does not inherit that context. Runtimes whose
 * coroutines are not Fibers share one context, so pass the client, store and
 * model to the helpers explicitly there.
 *
 * @example Basic usage with all parameters
 * context(function() {
 *     // All helper functions can now omit client/store/model parameters
 *     $allowed = allowed(tuple: tuple('user:anne', 'viewer', 'doc:1'));
 *     $users = users('doc:1', 'viewer', filter('user'));
 *     write(tuple('user:bob', 'editor', 'doc:1'));
 * }, client: $client, store: $store, model: $model);
 * @example Nested contexts with inheritance
 * context(function() {
 *     // Uses outer context's client and store
 *     $users1 = users('doc:1', 'viewer', filter('user')); // Uses model1
 *
 *     context(function() {
 *         // Inherits client/store, but uses different model
 *         $users2 = users('doc:2', 'editor', filter('user')); // Uses model2
 *     }, model: $model2);
 *
 * }, client: $client, store: $store, model: $model1);
 * @example Switching store in a nested context
 * context(function() {
 *     context(function() {
 *         // A different store and no model: uses $adminStore's latest model
 *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
 *     }, store: $adminStore);
 *
 *     context(function() {
 *         // A different store with a model: uses $adminModel
 *         $allowed = allowed(tuple: tuple('user:anne', 'admin', 'store:settings'));
 *     }, store: $adminStore, model: $adminModel);
 * }, client: $client, store: $userStore, model: $model);
 * @example Error handling
 * try {
 *     $result = context(function() {
 *         // If no context is active and helpers are called without params,
 *         // they will throw descriptive exceptions
 *         return allowed(tuple: tuple('user:test', 'viewer', 'doc:1'));
 *     }, client: $client); // Missing store/model will cause error
 * } catch (ClientException $e) {
 *     // Handle missing context parameters
 * }
 */
final class Context implements ContextInterface
{
    private const string NO_CONTEXT = 'No context is currently active. '
        . 'Wrap your code in Context::with() or use the context helper method.';

    private static ?self $current = null;

    /**
     * @var WeakMap<object, self>|null
     */
    private static ?WeakMap $fibers = null;

    private function __construct(
        private readonly ?ClientInterface $client = null,
        private readonly StoreInterface | string | null $store = null,
        private readonly AuthorizationModelInterface | string | null $model = null,
        private readonly ?self $previous = null,
        private readonly int $level = 0,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function current(): self
    {
        return self::active() ?? throw new RuntimeException(self::NO_CONTEXT);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function depth(): int
    {
        return self::active()->level ?? 0;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getClient(): ?ClientInterface
    {
        return self::active()?->client;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getModel(): AuthorizationModelInterface | string | null
    {
        return self::active()?->model;
    }

    /**
     * Get the previous context in the stack.
     */
    #[Override]
    public static function getPrevious(): ?self
    {
        return self::active()?->previous;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function getStore(): StoreInterface | string | null
    {
        return self::active()?->store;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function hasContext(): bool
    {
        return self::active() instanceof self;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function with(
        callable $fn,
        ?ClientInterface $client = null,
        StoreInterface | string | null $store = null,
        AuthorizationModelInterface | string | null $model = null,
    ): mixed {
        $previous = self::active();
        $inherited = $previous?->store;
        $switchesStore = null !== $store
            && null !== $inherited
            && self::storeId($store) !== self::storeId($inherited);
        $context = new self(
            client: $client ?? $previous?->client,
            store: $store ?? $inherited,
            model: $model ?? ($switchesStore ? null : $previous?->model),
            previous: $previous,
            level: ($previous->level ?? 0) + 1,
        );
        $fiber = Fiber::getCurrent();

        if (! $fiber instanceof Fiber) {
            self::$current = $context;

            try {
                return $fn();
            } finally {
                self::$current = $previous;
            }
        }

        $fibers = self::$fibers ??= new WeakMap;
        $entered = isset($fibers[$fiber]);
        $fibers[$fiber] = $context;
        unset($fiber);

        try {
            return $fn();
        } finally {
            $fiber = Fiber::getCurrent();

            if ($fiber instanceof Fiber) {
                if ($entered && $previous instanceof self) {
                    $fibers[$fiber] = $previous;
                } else {
                    unset($fibers[$fiber]);
                }
            }
        }
    }

    /**
     * Get the context that the running code reads.
     *
     * Inside a Fiber that has entered a context of its own, this is that Fiber's
     * innermost context; everywhere else it is the context of the code outside
     * any Fiber.
     *
     * @return self|null The active context, or null when none is active
     */
    private static function active(): ?self
    {
        $fiber = Fiber::getCurrent();

        if (! $fiber instanceof Fiber || ! self::$fibers instanceof WeakMap) {
            return self::$current;
        }

        return self::$fibers[$fiber] ?? self::$current;
    }

    /**
     * Get the ID of a store given as a store object or as an ID.
     *
     * @param  StoreInterface|string|null $store The store object, store ID, or null
     * @return string|null                The store ID, or null when no store is given
     */
    private static function storeId(StoreInterface | string | null $store): ?string
    {
        return $store instanceof StoreInterface ? $store->getId() : $store;
    }
}
