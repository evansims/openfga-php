<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use Override;

/**
 * A dashboard widget.
 */
final class Widget implements WidgetInterface
{
    /**
     * The label shown above the widget.
     */
    public const string LABEL = 'widget';

    /**
     * The label the dashboard uses in its own logs.
     *
     * @internal
     */
    public const string LOG_LABEL = 'widget-log';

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
    public function flush(): void
    {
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
