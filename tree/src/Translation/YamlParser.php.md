[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Translation](README.md) / `YamlParser.php`

# `src/Translation/YamlParser.php`

**100.0%** of lines covered: 49 of 49.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Translation/YamlParser.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Translation;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
      9         use OpenFGA\{Messages};
     10         use ReflectionException;
     11
     12         use function count;
     13         use function explode;
     14         use function file_get_contents;
     15         use function ltrim;
     16         use function strlen;
     17         use function substr;
     18         use function trim;
     19
     20         /**
     21          * Simple YAML parser for translation files.
     22          *
     23          * This lightweight YAML parser handles the specific structure used by OpenFGA
     24          * translation files. It supports basic key-value pairs, nested structures,
     25          * and simple comments. It does not support advanced YAML features like
     26          * anchors, references, or complex data types.
     27          *
     28          * The parser is optimized for the simple, flat-ish structure of translation
     29          * files and provides better performance than a full YAML library for this
     30          * specific use case.
     31          */
     32         final class YamlParser
     33         {
     34             /**
     35              * Parse a YAML file and return the structured data.
     36              *
     37              * @param string $filename Path to the YAML file to parse
     38              *
     39              * @throws ClientThrowable          If the file cannot be read or parsed
     40              * @throws InvalidArgumentException If message translation parameters are invalid
     41              * @throws ReflectionException      If exception location capture fails
     42              *
     43              * @return array<string, mixed> The parsed YAML data
     44              */
     45             public static function parseFile(string $filename): array
     46             {
+    47    90x          if (! file_exists($filename)) {
+    48     1x              throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_FILE_DOES_NOT_EXIST, ['filename' => $filename])]);
     49                 }
     50
+    51    89x          $content = file_get_contents($filename);
     52
+    53    89x          if (false === $content) {
     54                     throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_CANNOT_READ_FILE, ['filename' => $filename])]);
     55                 }
     56
+    57    89x          return self::parseString($content);
     58             }
     59
     60             /**
     61              * Parse a YAML string and return the structured data.
     62              *
     63              * @param string $yamlString The YAML content to parse
     64              *
     65              * @throws ClientThrowable          If the YAML cannot be parsed
     66              * @throws InvalidArgumentException If message translation parameters are invalid
     67              * @throws ReflectionException      If exception location capture fails
     68              *
     69              * @return array<string, mixed> The parsed YAML data
     70              *
     71              * @psalm-suppress UnsupportedReferenceUsage
     72              * @psalm-suppress MixedAssignment
     73              * @psalm-suppress MixedReturnStatement
     74              */
     75             public static function parseString(string $yamlString): array
     76             {
+    77   107x          $lines = explode("\n", $yamlString);
     78
     79                 /** @var array<string, mixed> $result */
+    80   107x          $result = [];
     81
     82                 /** @var array<array<string, mixed>> $stack */
+    83   107x          $stack = [&$result];
+    84   107x          $indentStack = [0];
     85
+    86   107x          foreach ($lines as $lineNumber => $line) {
+    87   107x              $trimmedLine = trim($line);
     88
     89                     // Skip empty lines and comments
+    90   107x              if ('' === $trimmedLine) {
+    91    92x                  continue;
     92                     }
     93
+    94   105x              if (str_starts_with($trimmedLine, '#')) {
+    95    90x                  continue;
     96                     }
     97
     98                     // Calculate indentation
+    99   105x              $indent = strlen($line) - strlen(ltrim($line));
    100
    101                     // Handle indentation changes
+   102   105x              while (1 < count($indentStack) && $indent <= $indentStack[count($indentStack) - 1]) {
+   103    94x                  array_pop($stack);
+   104    94x                  array_pop($indentStack);
    105                     }
    106
    107                     // Parse the line
+   108   105x              if (! str_contains($trimmedLine, ':')) {
+   109     3x                  throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_INVALID_SYNTAX_MISSING_COLON, ['line_number' => $lineNumber + 1])]);
    110                     }
    111
+   112   105x              $parts = explode(':', $trimmedLine, 2);
    113
+   114   105x              [$key, $value] = $parts;
+   115   105x              $key = trim($key);
+   116   105x              $value = trim($value);
    117
+   118   105x              if ('' === $key) {
+   119     1x                  throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_INVALID_SYNTAX_EMPTY_KEY, ['line_number' => $lineNumber + 1])]);
    120                     }
    121
+   122   104x              if (0 === count($stack)) {
    123                         throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_INVALID_STRUCTURE, ['line_number' => $lineNumber + 1])]);
    124                     }
    125
+   126   104x              $currentLevel = &$stack[count($stack) - 1];
    127
+   128   104x              if ('' === $value) {
    129                         // This is a parent key for nested values
    130                         /** @var array<string, mixed> $newArray */
+   131    94x                  $newArray = [];
+   132    94x                  $currentLevel[$key] = $newArray;
+   133    94x                  $stack[] = &$currentLevel[$key];
+   134    94x                  $indentStack[] = $indent;
    135                     } else {
    136                         // This is a key-value pair
+   137   104x                  $currentLevel[$key] = self::parseValue($value);
    138                     }
    139                 }
    140
+   141   105x          return $result;
    142             }
    143
    144             /**
    145              * Parse a YAML value, handling strings and basic types.
    146              *
    147              * @param  string $value The value string to parse
    148              * @return mixed  The parsed value
    149              */
    150             private static function parseValue(string $value): mixed
    151             {
+   152   104x          $value = trim($value);
    153
    154                 // Handle quoted strings
+   155   104x          if ((str_starts_with($value, "'") && str_ends_with($value, "'"))
+   156   104x              || (str_starts_with($value, '"') && str_ends_with($value, '"'))) {
+   157    95x              return substr($value, 1, -1);
    158                 }
    159
    160                 // Handle boolean values
+   161    13x          if ('true' === $value) {
+   162     2x              return true;
    163                 }
    164
+   165    13x          if ('false' === $value) {
+   166     1x              return false;
    167                 }
    168
    169                 // Handle null values
+   170    12x          if ('null' === $value || '~' === $value) {
+   171     1x              return null;
    172                 }
    173
    174                 // Handle numeric values
+   175    11x          if (is_numeric($value)) {
+   176     2x              return str_contains($value, '.') ? (float) $value : (int) $value;
    177                 }
    178
    179                 // Everything else is a string
+   180     9x          return $value;
    181             }
    182         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
