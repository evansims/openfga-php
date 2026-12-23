<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

/**
 * The sizes a widget can take on the dashboard.
 */
enum WidgetSize: string
{
    case Large = 'large';

    /**
     * The size the dashboard uses to measure a widget.
     *
     * @internal
     */
    case Probe = 'probe';

    case Small = 'small';

    /**
     * The size a new widget has.
     */
    public static function initial(): self
    {
        return self::Small;
    }
}
