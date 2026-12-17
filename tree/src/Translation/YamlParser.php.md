[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Translation](README.md) / `YamlParser.php`

# `src/Translation/YamlParser.php`

**100.0%** of lines covered: 50 of 50.

[View on GitHub](https://github.com/evansims/openfga-php/blob/12897fd0d599f066eb4551cf913e92e71111294b/src/Translation/YamlParser.php) at `12897fd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#167 fix: correct nine SDK bugs found by the docs pass](https://github.com/evansims/openfga-php/pull/167) |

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
     16         use function str_replace;
     17         use function strlen;
     18         use function substr;
     19         use function trim;
     20
     21         /**
     22          * Simple YAML parser for translation files.
     23          *
     24          * This lightweight YAML parser handles the specific structure used by OpenFGA
     25          * translation files. It supports basic key-value pairs, nested structures,
     26          * and simple comments. It does not support advanced YAML features like
     27          * anchors, references, or complex data types.
     28          *
     29          * The parser is optimized for the simple, flat-ish structure of translation
     30          * files and provides better performance than a full YAML library for this
     31          * specific use case.
     32          */
     33         final class YamlParser
     34         {
     35             /**
     36              * Parse a YAML file and return the structured data.
     37              *
     38              * @param string $filename Path to the YAML file to parse
     39              *
     40              * @throws ClientThrowable          If the file cannot be read or parsed
     41              * @throws InvalidArgumentException If message translation parameters are invalid
     42              * @throws ReflectionException      If exception location capture fails
     43              *
     44              * @return array<string, mixed> The parsed YAML data
     45              */
     46             public static function parseFile(string $filename): array
     47             {
+    48  1802x          if (! file_exists($filename)) {
+    49     1x              throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_FILE_DOES_NOT_EXIST, ['filename' => $filename])]);
     50                 }
     51
+    52  1802x          $content = file_get_contents($filename);
     53
+    54  1802x          if (false === $content) {
     55                     throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_CANNOT_READ_FILE, ['filename' => $filename])]);
     56                 }
     57
+    58  1802x          return self::parseString($content);
     59             }
     60
     61             /**
     62              * Parse a YAML string and return the structured data.
     63              *
     64              * @param string $yamlString The YAML content to parse
     65              *
     66              * @throws ClientThrowable          If the YAML cannot be parsed
     67              * @throws InvalidArgumentException If message translation parameters are invalid
     68              * @throws ReflectionException      If exception location capture fails
     69              *
     70              * @return array<string, mixed> The parsed YAML data
     71              *
     72              * @psalm-suppress UnsupportedReferenceUsage
     73              * @psalm-suppress MixedAssignment
     74              * @psalm-suppress MixedReturnStatement
     75              */
     76             public static function parseString(string $yamlString): array
     77             {
+    78  1819x          $lines = explode("\n", $yamlString);
     79
     80                 /** @var array<string, mixed> $result */
+    81  1819x          $result = [];
     82
     83                 /** @var array<array<string, mixed>> $stack */
+    84  1819x          $stack = [&$result];
+    85  1819x          $indentStack = [0];
     86
+    87  1819x          foreach ($lines as $lineNumber => $line) {
+    88  1819x              $trimmedLine = trim($line);
     89
     90                     // Skip empty lines and comments
+    91  1819x              if ('' === $trimmedLine) {
+    92  1805x                  continue;
     93                     }
     94
+    95  1817x              if (str_starts_with($trimmedLine, '#')) {
+    96  1803x                  continue;
     97                     }
     98
     99                     // Calculate indentation
+   100  1817x              $indent = strlen($line) - strlen(ltrim($line));
    101
    102                     // Handle indentation changes
+   103  1817x              while (1 < count($indentStack) && $indent <= $indentStack[count($indentStack) - 1]) {
+   104  1807x                  array_pop($stack);
+   105  1807x                  array_pop($indentStack);
    106                     }
    107
    108                     // Parse the line
+   109  1817x              if (! str_contains($trimmedLine, ':')) {
+   110     3x                  throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_INVALID_SYNTAX_MISSING_COLON, ['line_number' => $lineNumber + 1])]);
    111                     }
    112
+   113  1817x              $parts = explode(':', $trimmedLine, 2);
    114
+   115  1817x              [$key, $value] = $parts;
+   116  1817x              $key = trim($key);
+   117  1817x              $value = trim($value);
    118
+   119  1817x              if ('' === $key) {
+   120     1x                  throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_INVALID_SYNTAX_EMPTY_KEY, ['line_number' => $lineNumber + 1])]);
    121                     }
    122
+   123  1817x              if (0 === count($stack)) {
    124                         throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::YAML_INVALID_STRUCTURE, ['line_number' => $lineNumber + 1])]);
    125                     }
    126
+   127  1817x              $currentLevel = &$stack[count($stack) - 1];
    128
+   129  1817x              if ('' === $value) {
    130                         // This is a parent key for nested values
    131                         /** @var array<string, mixed> $newArray */
+   132  1807x                  $newArray = [];
+   133  1807x                  $currentLevel[$key] = $newArray;
+   134  1807x                  $stack[] = &$currentLevel[$key];
+   135  1807x                  $indentStack[] = $indent;
    136                     } else {
    137                         // This is a key-value pair
+   138  1817x                  $currentLevel[$key] = self::parseValue($value);
    139                     }
    140                 }
    141
+   142  1819x          return $result;
    143             }
    144
    145             /**
    146              * Parse a YAML value, handling strings and basic types.
    147              *
    148              * @param  string $value The value string to parse
    149              * @return mixed  The parsed value
    150              */
    151             private static function parseValue(string $value): mixed
    152             {
+   153  1817x          $value = trim($value);
    154
    155                 // Handle quoted strings
+   156  1817x          if (str_starts_with($value, "'") && str_ends_with($value, "'")) {
+   157  1804x              return str_replace("''", "'", substr($value, 1, -1));
    158                 }
    159
+   160  1817x          if (str_starts_with($value, '"') && str_ends_with($value, '"')) {
+   161  1809x              return substr($value, 1, -1);
    162                 }
    163
    164                 // Handle boolean values
+   165    13x          if ('true' === $value) {
+   166     2x              return true;
    167                 }
    168
+   169    13x          if ('false' === $value) {
+   170     1x              return false;
    171                 }
    172
    173                 // Handle null values
+   174    12x          if ('null' === $value || '~' === $value) {
+   175     1x              return null;
    176                 }
    177
    178                 // Handle numeric values
+   179    11x          if (is_numeric($value)) {
+   180     2x              return str_contains($value, '.') ? (float) $value : (int) $value;
    181                 }
    182
    183                 // Everything else is a string
+   184     9x          return $value;
    185             }
    186         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
