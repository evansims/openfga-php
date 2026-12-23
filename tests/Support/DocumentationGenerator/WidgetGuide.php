<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use InvalidArgumentException;

/**
 * Explains how to place widgets
 * on a dashboard.
 *
 * A dashboard holds R&D's widgets, each
 * smaller than <main>.
 *
 * ## Placing a widget
 * Place the widget:
 * 1. Pick a slot, as
 *    `left|right` or <none>
 * 2. Call the board
 *
 *    A slot that is taken stays as it is.
 *
 * ```php
 * $board = WidgetBoard::blank();
 *
 *
 * # The <first> slot
 * $board->place($widget)
 *     ->in('left' | 'right');
 * ```
 * Any other slot is refused.
 */
final class WidgetGuide
{
    /**
     * Shown when no guide fits.
     *
     * Covers:
     * - the left | right
     *   slots
     * - the header
     *
     * ```
     * left | right
     * ```
     */
    public const string FALLBACK = 'none';

    /**
     * Place a widget in a slot.
     *
     * Note: The board refuses a slot that
     * is taken.
     *
     * Slots:
     * - Left:
     *   - top
     *   - bottom, below the
     *     fold
     * - Right
     *
     * As text:
     *
     *     place left
     *       top
     *
     *     place right
     *
     * Slots stay
     * in order.
     *
     * @param string $slot The slot, one of:
     *                     - left, the default
     *                     side
     *                     - right
     *
     * @throws InvalidArgumentException if the slot:
     *                                  - is <unknown>
     *                                  - is taken
     *
     *                                  Nothing is placed then
     *
     * @return bool whether the widget was placed:
     *              - true, in the slot
     *              - false, nowhere
     *
     *              A full board places none
     */
    public function place(string $slot): bool
    {
        return '' !== $slot;
    }
}
