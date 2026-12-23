<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

/**
 * The widgets one visitor has open.
 */
final class WidgetSession
{
    /**
     * Start a session.
     *
     * @internal Only the dashboard calls this
     */
    public function __construct()
    {
    }

    /**
     * End the session.
     */
    public function end(): void
    {
    }
}
