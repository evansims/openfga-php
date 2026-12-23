<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use InvalidArgumentException;
use OpenFGA\Models\Enums\Consistency;
use Override;
use Psr\Http\Message\ResponseInterface;

/**
 * Keeps the widgets of a dashboard in order, so that `first()` finds the oldest one and a call to `map(static fn)` works from there.
 *
 * @implements WidgetListInterface<\OpenFGA\Tests\Support\DocumentationGenerator\Widget>
 */
final class WidgetList implements WidgetListInterface
{
    /**
     * Add the widgets a server sent.
     *
     * @param ResponseInterface $response The response that lists them
     */
    public function fill(ResponseInterface $response): void
    {
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException
     */
    #[Override]
    public function first(callable $matches, array $options, ?Consistency $freshness): ?WidgetInterface
    {
        return null;
    }

    /**
     * Turn each widget into something else, without calling the network.
     *
     * @param  callable(WidgetInterface): mixed $convert Converts a widget
     * @return list<mixed>
     */
    #[Override]
    public function map(callable $convert): array
    {
        return [];
    }
}
