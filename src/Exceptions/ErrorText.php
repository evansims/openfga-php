<?php

declare(strict_types=1);

namespace OpenFGA\Exceptions;

use function implode;
use function ord;
use function preg_replace;
use function preg_replace_callback;
use function rawurlencode;
use function strlen;
use function substr;

/**
 * Make server error text safe to hold in an exception's message or context.
 *
 * A server can answer with error text of any length, holding line breaks that forge log
 * lines or escape sequences that drive a terminal. Every place the SDK copies that text
 * into an exception passes it through here first, so a failure never carries more than
 * 8 KiB of it, and shows its control characters instead of holding them.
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
     * Matches one control character: C0, DEL, or C1 as UTF-8 or as a lone byte.
     *
     * Every other valid multi-byte character is skipped whole, so its bytes never count as C1.
     */
    private const string CONTROL_CHARACTER = '/(?:\xC2[\xA0-\xBF]|[\xC3-\xDF][\x80-\xBF]'
        . '|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEF][\x80-\xBF]{2}'
        . '|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF4][\x80-\xBF]{3})(*SKIP)(*FAIL)'
        . '|\xC2[\x80-\x9F]|[\x00-\x1F\x7F-\x9F]/';

    /**
     * Matches the start of an escape at the end of cut text, such as '%', '%1' or '%C2%9'.
     */
    private const string PARTIAL_ESCAPE = '/(?:%C2)?%[0-9A-F]?\z|%C2\z/';

    /**
     * Show text's control characters and cut it to at most 8 KiB.
     *
     * Control characters are percent-encoded as escape() does. Neither a UTF-8 character nor an
     * escape is split by the cut. Only the first 8 KiB of the text are looked at, so the work
     * does not grow with what the server sent. Text that went through here once is not changed
     * by going through again.
     *
     * @param  string $text The error text from the server (for example "bad\nrequest")
     * @return string The text with its control characters escaped (for example 'bad%0Arequest'), at most 8 KiB
     */
    public static function cut(string $text): string
    {
        $shown = self::escape(self::fit($text));

        if (self::MAX_BYTES >= strlen($shown)) {
            return $shown;
        }

        return preg_replace(self::PARTIAL_ESCAPE, '', self::fit($shown)) ?? '';
    }

    /**
     * Percent-encode every control character in a text, whatever its length.
     *
     * The C0 control characters (line breaks and tabs included), DEL and the C1 control
     * characters are replaced. A byte from 0x80 to 0x9F that is not part of a valid UTF-8
     * character counts as C1, because a terminal may read it as one.
     *
     * @param  string $text The text to show (for example "\x1B[31mred")
     * @return string The text without a raw control character (for example '%1B[31mred')
     */
    public static function escape(string $text): string
    {
        return preg_replace_callback(
            self::CONTROL_CHARACTER,
            static fn (array $match): string => rawurlencode(implode('', $match)),
            $text,
        ) ?? '';
    }

    /**
     * Cut text to at most 8 KiB without splitting a UTF-8 character.
     *
     * When the cut falls inside a multi-byte character, it moves back to that character's first
     * byte, at most three bytes, so text that was valid UTF-8 stays valid without ext-mbstring.
     *
     * @param  string $text The text to cut (for example 'deadline exceeded')
     * @return string The text unchanged when it fits, or its first 8 KiB less any partial character
     */
    private static function fit(string $text): string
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
