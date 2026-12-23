<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

/**
 * A board of widgets, made by its factory only.
 */
final class WidgetBoard
{
    /**
     * Create a board, which only the factory does.
     */
    private function __construct()
    {
    }

    /**
     * Create an empty board.
     *
     * @return self The board
     */
    public static function blank(): self
    {
        return new self;
    }
}
