<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use function ord;
use function strlen;
use function substr;

/**
 * Keep server error text short enough to hold in an exception's context.
 *
 * A server can answer with error text of any length. Every place the SDK copies that
 * text into an exception context cuts it here first, so a failure never carries more
 * than 8 KiB of it.
 *
 * @internal
 */
final class ErrorText
{
    /**
     * The most server error text kept in an exception's context, in bytes.
     */
    public const int MAX_BYTES = 8_192;

    /**
     * Cut text to at most 8 KiB without splitting a UTF-8 character.
     *
     * When the cut falls inside a multi-byte character, it moves back to that character's first
     * byte, at most three bytes, so text that was valid UTF-8 stays valid without ext-mbstring.
     *
     * @param  string $text The error text from the server (for example 'deadline exceeded')
     * @return string The text unchanged when it fits, or its first 8 KiB less any partial character
     */
    public static function cut(string $text): string
    {
        if (self::MAX_BYTES >= strlen($text)) {
            return $text;
        }

        $end = self::MAX_BYTES;

        while (self::MAX_BYTES - 3 < $end && 0x80 === (ord($text[$end]) & 0xC0)) {
            --$end;
        }

        return substr($text, 0, $end);
    }
}
