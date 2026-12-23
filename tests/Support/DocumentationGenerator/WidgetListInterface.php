<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use InvalidArgumentException;
use LogicException;
use OpenFGA\Models\Enums\Consistency as Freshness;

/**
 * Lists the widgets of a dashboard.
 *
 * @template T of WidgetInterface
 */
interface WidgetListInterface
{
    /**
     * Find the first widget that matches.
     *
     * @param callable(T): bool                                        $matches   Tests a widget
     * @param array<string, list<array{key: string, value: int|null}>> $options   The options by name
     * @param ?Freshness                                               $freshness How fresh the list must be
     *
     * @throws InvalidArgumentException If an option is unknown
     * @throws LogicException           If the list is empty
     *
     * @return T|null The widget, or null when none matches
     */
    public function first(callable $matches, array $options, ?Freshness $freshness): ?WidgetInterface;

    /**
     * Turn each widget into something else.
     *
     * @template T
     *
     * @param  callable(WidgetInterface): T $convert Converts a widget
     * @return list<T>                      The results, in order
     */
    public function map(callable $convert): array;
}
