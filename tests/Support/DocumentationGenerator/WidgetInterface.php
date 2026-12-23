<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use InvalidArgumentException;

/**
 * Renders a dashboard widget.
 */
interface WidgetInterface
{
    /**
     * Describe the widget.
     *
     * @param array<string, int|string> $attributes The HTML attributes, such as
     *                                              `['id' => 'sales']`, or none
     *                                              for the default
     * @param callable(string): string  $escape     Escapes a value
     * @param ?string                   $title      The title, or null for the
     *                                              widget's own
     *
     * @throws InvalidArgumentException If an attribute is not
     *                                  one the widget knows
     *
     * @return array{
     *     title: string,
     *     tags: list<string>,
     * }|null The title and the tags, or null
     *        when the widget is empty
     */
    public function describe(array $attributes, callable $escape, ?string $title): ?array;

    /**
     * Drop the output the widget has buffered.
     *
     * @internal Only the dashboard calls this, between renders
     */
    public function flush(): void;

    /**
     * Render the widget as HTML.
     *
     * @return string The rendered HTML
     */
    public function render(): string;

    /**
     * Put the widget back in its initial state.
     */
    public function reset(): void;
}
