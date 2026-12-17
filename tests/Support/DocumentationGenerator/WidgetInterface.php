<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

/**
 * Renders a dashboard widget.
 */
interface WidgetInterface
{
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
