[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `ErrorText.php`

# `src/Exceptions/ErrorText.php`

**100.0%** of lines covered: 15 of 15.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Exceptions/ErrorText.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | added | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Exceptions;
      6
      7         use function implode;
      8         use function ord;
      9         use function preg_replace;
     10         use function preg_replace_callback;
     11         use function rawurlencode;
     12         use function strlen;
     13         use function substr;
     14
     15         /**
     16          * Make server error text safe to hold in an exception's message or context.
     17          *
     18          * A server can answer with error text of any length, holding line breaks that forge log
     19          * lines or escape sequences that drive a terminal. Every place the SDK copies that text
     20          * into an exception passes it through here first, so a failure never carries more than
     21          * 8 KiB of it, and shows its control characters instead of holding them.
     22          *
     23          * @internal
     24          */
     25         final class ErrorText
     26         {
     27             /**
     28              * The most server error text kept in an exception's context, in bytes.
     29              */
     30             public const int MAX_BYTES = 8_192;
     31
     32             /**
     33              * Matches one control character: C0, DEL, or C1 as UTF-8 or as a lone byte.
     34              *
     35              * Every other valid multi-byte character is skipped whole, so its bytes never count as C1.
     36              */
     37             private const string CONTROL_CHARACTER = '/(?:\xC2[\xA0-\xBF]|[\xC3-\xDF][\x80-\xBF]'
     38                 . '|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEF][\x80-\xBF]{2}'
     39                 . '|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF4][\x80-\xBF]{3})(*SKIP)(*FAIL)'
     40                 . '|\xC2[\x80-\x9F]|[\x00-\x1F\x7F-\x9F]/';
     41
     42             /**
     43              * Matches the start of an escape at the end of cut text, such as '%', '%1' or '%C2%9'.
     44              */
     45             private const string PARTIAL_ESCAPE = '/(?:%C2)?%[0-9A-F]?\z|%C2\z/';
     46
     47             /**
     48              * Show text's control characters and cut it to at most 8 KiB.
     49              *
     50              * Control characters are percent-encoded as escape() does. Neither a UTF-8 character nor an
     51              * escape is split by the cut. Only the first 8 KiB of the text are looked at, so the work
     52              * does not grow with what the server sent. Text that went through here once is not changed
     53              * by going through again.
     54              *
     55              * @param  string $text The error text from the server (for example "bad\nrequest")
     56              * @return string The text with its control characters escaped (for example 'bad%0Arequest'), at most 8 KiB
     57              */
     58             public static function cut(string $text): string
     59             {
+    60   525x          $shown = self::escape(self::fit($text));
     61
+    62   525x          if (self::MAX_BYTES >= strlen($shown)) {
+    63   513x              return $shown;
     64                 }
     65
+    66    12x          return preg_replace(self::PARTIAL_ESCAPE, '', self::fit($shown)) ?? '';
     67             }
     68
     69             /**
     70              * Percent-encode every control character in a text, whatever its length.
     71              *
     72              * The C0 control characters (line breaks and tabs included), DEL and the C1 control
     73              * characters are replaced. A byte from 0x80 to 0x9F that is not part of a valid UTF-8
     74              * character counts as C1, because a terminal may read it as one.
     75              *
     76              * @param  string $text The text to show (for example "\x1B[31mred")
     77              * @return string The text without a raw control character (for example '%1B[31mred')
     78              */
     79             public static function escape(string $text): string
     80             {
+    81   572x          return preg_replace_callback(
+    82   572x              self::CONTROL_CHARACTER,
+    83   572x              static fn (array $match): string => rawurlencode(implode('', $match)),
+    84   572x              $text,
+    85   572x          ) ?? '';
     86             }
     87
     88             /**
     89              * Cut text to at most 8 KiB without splitting a UTF-8 character.
     90              *
     91              * When the cut falls inside a multi-byte character, it moves back to that character's first
     92              * byte, at most three bytes, so text that was valid UTF-8 stays valid without ext-mbstring.
     93              *
     94              * @param  string $text The text to cut (for example 'deadline exceeded')
     95              * @return string The text unchanged when it fits, or its first 8 KiB less any partial character
     96              */
     97             private static function fit(string $text): string
     98             {
+    99   525x          if (self::MAX_BYTES >= strlen($text)) {
+   100   506x              return $text;
    101                 }
    102
+   103    30x          $end = self::MAX_BYTES;
    104
+   105    30x          while (self::MAX_BYTES - 3 < $end && 0x80 === (ord($text[$end]) & 0xC0)) {
+   106     6x              --$end;
    107                 }
    108
+   109    30x          return substr($text, 0, $end);
    110             }
    111         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
