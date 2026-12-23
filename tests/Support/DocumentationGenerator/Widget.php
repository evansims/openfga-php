<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use InvalidArgumentException;
use LogicException;
use Override;

/**
 * A dashboard widget.
 */
final class Widget implements WidgetInterface
{
    /**
     * The label shown above the widget, unless the dashboard
     * gives it a title of its own, as in `$titles['sales'] | null`.
     *
     * @var string The label
     */
    public const string LABEL = 'widget';

    /**
     * The label the dashboard uses in its own logs.
     *
     * @internal
     */
    public const string LOG_LABEL = 'widget-log';

    /**
     * Create a widget from stored data.
     *
     * @param array{
     *     name: string,
     *     size?: 'large'|'small',
     * } $data The stored data
     *
     * @throws InvalidArgumentException If the name is empty | or
     *                                  the size is <unknown>
     * @throws LogicException
     *
     * @return static The widget
     */
    public static function fromArray(array $data): static
    {
        return new self;
    }

    /**
     * The cache that holds this widget's rendered output.
     *
     * @return WidgetCache The cache
     */
    public function cache(): WidgetCache
    {
        return new WidgetCache;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function describe(array $attributes, callable $escape, ?string $title): ?array
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function flush(): void
    {
    }

    /**
     * **Important:** Joins this widget with another,
     * keeping R&D's <b>bold</b> titles.
     *
     * @param  self|string|null                                  $other The other widget, or its `id|name`
     * @return array<string, WidgetCache|WidgetInterface>|string The widgets by name | or a
     *                                                           message
     */
    public function join(self | string | null $other): array | string
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function render(): string
    {
        return '<div></div>';
    }

    /**
     * Render the widget without escaping its content.
     *
     * @internal Only the dashboard's preview calls this
     */
    public function renderUnescaped(): string
    {
        return '<div></div>';
    }

    /**
     * Put the widget back in its initial state.
     *
     * @internal Only the dashboard calls this, when it reloads
     */
    #[Override]
    public function reset(): void
    {
    }
}
