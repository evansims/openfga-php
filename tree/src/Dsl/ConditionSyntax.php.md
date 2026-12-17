[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Dsl](README.md) / `ConditionSyntax.php`

# `src/Dsl/ConditionSyntax.php`

**100.0%** of lines covered: 174 of 174.

[View on GitHub](https://github.com/evansims/openfga-php/blob/3e3e6b4db0466c6a253835d5cd7c16b6f6e3e693/src/Dsl/ConditionSyntax.php) at `3e3e6b4`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Dsl;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
      9         use OpenFGA\Messages;
     10         use OpenFGA\Models\Collections\ConditionsInterface;
     11         use OpenFGA\Models\{ConditionInterface, ConditionParameterInterface};
     12         use OpenFGA\Translation\Translator;
     13         use ReflectionException;
     14
     15         use function chr;
     16         use function strlen;
     17
     18         /**
     19          * Reads and writes the condition blocks of the OpenFGA DSL, the section that follows the type definitions.
     20          *
     21          * A block is `condition name(parameter: type, ...) { expression }`. The reader scans the section once, left to
     22          * right, and knows the CEL string literals and `//` comments an expression may hold, so a brace, a "#" or the word
     23          * `condition` inside one never ends a block or starts a comment. The transformer hands it everything from the first
     24          * line that begins a section, and appends what it writes after the type definitions.
     25          *
     26          * @internal
     27          *
     28          * @see https://openfga.dev/docs/modeling/conditions Conditions in the OpenFGA DSL
     29          */
     30         final class ConditionSyntax
     31         {
     32             /**
     33              * The bytes that separate words on a line, as the grammar's WHITESPACE does: space, tab and form feed.
     34              */
     35             public const string BLANK = " \t\f";
     36
     37             /**
     38              * A condition or parameter name: a letter or "_", then letters, digits, "_" or "-", in ASCII ranges.
     39              */
     40             public const string IDENTIFIER = '[A-Za-z_]' . self::IDENTIFIER_BYTE . '*';
     41
     42             /**
     43              * A byte that continues an identifier, a letter, a digit, "_" or "-", as the grammar's IDENTIFIER reads one; a
     44              * keyword followed by one of these is part of a longer name.
     45              */
     46             public const string IDENTIFIER_BYTE = '[A-Za-z0-9_-]';
     47
     48             /**
     49              * A line break, as the grammar's NEWLINE reads one: a carriage return then a line feed, or either of them alone.
     50              */
     51             public const string LINE_BREAK_PATTERN = '/' . self::LINE_BREAKS . '|[' . self::LINE_BREAKS . ']/';
     52
     53             /**
     54              * The bytes that end a line, as the grammar's NEWLINE does: a carriage return, a line feed, or both.
     55              */
     56             public const string LINE_BREAKS = "\r\n";
     57
     58             /**
     59              * A condition or parameter name as the grammar's CONDITION_DEF lexer mode reads one: an IDENTIFIER that is not a
     60              * parameter type word, such as `int` or `map`, which that mode reads as a type.
     61              */
     62             private const string DEFINITION_NAME = '(?!(?:list|map|' . self::PARAMETER_TYPES . ')(?!' . self::IDENTIFIER_BYTE
     63                 . '))' . self::IDENTIFIER;
     64
     65             /**
     66              * A block's header from its first byte: the keyword, blanks, the name, which group 1 captures, and "(".
     67              */
     68             private const string HEADER_PATTERN = '/condition[' . self::BLANK . ']+(' . self::DEFINITION_NAME . ')['
     69                 . self::BLANK . ']*\(/A';
     70
     71             /**
     72              * A line, trimmed, that starts the condition section: the keyword, then a space, a tab, a form feed, a "(" or its
     73              * end.
     74              */
     75             private const string KEYWORD_PATTERN = '/^condition(?:[' . self::BLANK . '(]|$)/D';
     76
     77             /**
     78              * A line break that starts at the offset a match begins from: LINE_BREAK_PATTERN, anchored there.
     79              */
     80             private const string LINE_BREAK_AT = self::LINE_BREAK_PATTERN . 'A';
     81
     82             /**
     83              * A condition parameter: its name, which group 1 captures and which is not a parameter type word, then its type,
     84              * a list or map of a type or a type.
     85              */
     86             private const string PARAMETER_PATTERN = '/^(' . self::DEFINITION_NAME . ')[' . self::WHITESPACE . ']*:['
     87                 . self::WHITESPACE . ']*((?:list|map)<(?:' . self::PARAMETER_TYPES . ')>|(?:'
     88                 . self::PARAMETER_TYPES . '))$/D';
     89
     90             /**
     91              * The types a condition parameter, or the elements of its list or map, can have in the DSL.
     92              */
     93             private const string PARAMETER_TYPES = 'bool|string|int|uint|double|duration|timestamp|ipaddress';
     94
     95             /**
     96              * The bytes an expression's scan stops at: braces, quotes and the first byte of each kind of comment.
     97              */
     98             private const string SIGNIFICANT = '{}"\'#/';
     99
    100             /**
    101              * The prefix of every TypeName value, which the DSL leaves out (TYPE_NAME_STRING is written string).
    102              */
    103             private const string TYPE_NAME_PREFIX = 'TYPE_NAME_';
    104
    105             /**
    106              * Whitespace as the grammar reads it between and inside blocks: its blanks and its line breaks.
    107              */
    108             private const string WHITESPACE = self::BLANK . self::LINE_BREAKS;
    109
    110             /**
    111              * The bytes a CEL identifier may hold; a string prefix after one of them is part of that identifier.
    112              */
    113             private const string WORD_BYTES = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_';
    114
    115             /**
    116              * Show the control bytes of DSL input that a refusal quotes, so that no message hides one.
    117              *
    118              * Each byte below 0x20 is written as its Unicode control picture, U+2400 to U+241F, so a NUL is shown as "␀", a
    119              * tab as "␉" and a line feed as "␊", and 0x7F is shown as "␡", U+2421. Every other byte is shown as it is, a
    120              * backslash included, so a CEL escape such as `"\t"` or a pattern such as `"^\\d+$"` reads as it was written and
    121              * cannot be mistaken for a control byte. A control picture typed in the input reads the same as the byte it
    122              * stands for, and bytes above 0x7F are shown as they are. Every refusal of the transformer and of this reader that
    123              * quotes a line or a term of its input quotes it through this method.
    124              *
    125              * @param  string $input The line or term to quote (for example "type a\0")
    126              * @return string The input with its control bytes shown (for example "type a␀")
    127              */
    128             public static function printable(string $input): string
    129             {
+   130   292x          return strtr($input, self::controlPictures());
    131             }
    132
    133             /**
    134              * Read the condition section of a DSL document into the conditions the API takes, keyed by name.
    135              *
    136              * A line ends at a carriage return, a line feed or both. Between blocks only whitespace and "#" comments, which run
    137              * to the end of the line, may appear. Each block is `condition`, spaces, tabs or form feeds, a name (a letter or
    138              * "_", then letters, digits, "_" or "-", other than a parameter type word such as `int` or `map`), "(", the
    139              * parameter list up to the first ")" outside a "#" comment, whose parameter names are not parameter type words
    140              * either, then "{", the expression and the "}" that closes it; whitespace and "#" comments may come between ")"
    141              * and "{", and another block may follow on the same line. In the parameter list, a line that starts with "#" is
    142              * dropped, and so is a trailing comment, a blank then "#" and the rest of the line; a "#" with no blank before it
    143              * is part of the parameter, which is then refused. The expression's braces are counted outside CEL string
    144              * literals and `//` comments. Outside a string or a `//` comment, "#" starts a comment to the end of the line,
    145              * which is dropped with the spaces before it, and a line of only a comment is dropped whole; `//` comments, which
    146              * run to the end of the line, are kept for the server. The expression is the rest, trimmed. The scan takes time in
    147              * proportion to the length of the section.
    148              *
    149              * @param string $section The DSL from the first line that starts the section (for example
    150              *                        `condition in_region(region: string) {\n  region == "us"\n}`)
    151              *
    152              * @throws ClientThrowable          If a block cannot be read, a parameter is invalid, or a name is used twice
    153              * @throws InvalidArgumentException If translation parameters are invalid
    154              * @throws ReflectionException      If exception location capture fails
    155              *
    156              * @return array<string, array{name: string, expression: string, parameters: array<string, array<string, mixed>>}>
    157              */
    158             public static function read(string $section): array
    159             {
+   160   393x          $conditions = [];
+   161   393x          $length = strlen($section);
+   162   393x          $offset = self::skipComments($section, 0);
    163
+   164   393x          while ($offset < $length) {
+   165   139x              [$condition, $offset] = self::readBlock($section, $offset);
    166
+   167    77x              if (isset($conditions[$condition['name']])) {
+   168     2x                  $message = Translator::trans(Messages::DSL_DUPLICATE_CONDITION, ['condition' => $condition['name']]);
    169
+   170     2x                  throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    171                     }
    172
+   173    77x              $conditions[$condition['name']] = $condition;
+   174    77x              $offset = self::skipComments($section, $offset);
    175                 }
    176
+   177   322x          return $conditions;
    178             }
    179
    180             /**
    181              * Check whether a line of DSL starts the condition section.
    182              *
    183              * The section starts at the first line that, trimmed of spaces, tabs and form feeds, begins with `condition`
    184              * followed by one of those, "(" or the end of the line. A line such as `Condition`, `conditions` or one that
    185              * starts with a vertical tab does not start it.
    186              *
    187              * @param  string $line One line of DSL (for example 'condition in_region(region: string) {')
    188              * @return bool   True if the line starts the condition section
    189              */
    190             public static function startsSection(string $line): bool
    191             {
+   192   521x          return 1 === preg_match(self::KEYWORD_PATTERN, trim($line, self::BLANK));
    193             }
    194
    195             /**
    196              * Write a model's conditions as DSL condition blocks, ordered by name and separated by a blank line.
    197              *
    198              * Each block is `condition name(parameter: type, ...) {`, the expression after two spaces, then `}`, with the
    199              * parameters ordered by name.
    200              *
    201              * @param ConditionsInterface|null $conditions The model's conditions, if it has any
    202              *
    203              * @throws ClientThrowable If reading a condition's parameters fails
    204              *
    205              * @return string The blocks, or '' for a model without conditions
    206              */
    207             public static function write(?ConditionsInterface $conditions): string
    208             {
+   209   348x          if (! $conditions instanceof ConditionsInterface) {
+   210   293x              return '';
    211                 }
    212
+   213    56x          $sorted = array_values($conditions->toArray());
+   214    56x          usort(
+   215    56x              $sorted,
+   216    56x              static fn (ConditionInterface $a, ConditionInterface $b): int => strcmp($a->getName(), $b->getName()),
+   217    56x          );
    218
+   219    56x          $blocks = [];
    220
+   221    56x          foreach ($sorted as $condition) {
+   222     9x              $parameters = [];
    223
+   224     9x              foreach ($condition->getParameters() ?? [] as $name => $parameter) {
+   225     6x                  $parameters[$name] = $name . ': ' . self::writeParameterType($parameter);
    226                     }
    227
+   228     9x              ksort($parameters, SORT_STRING);
    229
+   230     9x              $blocks[] = 'condition ' . $condition->getName() . '(' . implode(', ', $parameters) . ") {\n  "
+   231     9x                  . $condition->getExpression() . "\n}";
    232                 }
    233
+   234    56x          return implode("\n\n", $blocks);
    235             }
    236
    237             /**
    238              * The Unicode control picture of each control byte, keyed by the byte: U+2400 to U+241F for the bytes below 0x20,
    239              * and U+2421 for 0x7F.
    240              *
    241              * @return array<string, string>
    242              */
    243             private static function controlPictures(): array
    244             {
+   245   292x          $pictures = ["\x7F" => "\u{2421}"];
    246
+   247   292x          for ($byte = 0; 0x20 > $byte; ++$byte) {
+   248   292x              $pictures[chr($byte)] = "\xE2\x90" . chr(0x80 + $byte);
    249                 }
    250
+   251   292x          return $pictures;
    252             }
    253
    254             /**
    255              * Check whether the bytes before a quote make it a raw string, whose backslashes escape nothing.
    256              *
    257              * A raw string's prefix is "r" or "R", optionally after a bytes prefix "b" or "B", and counts only when it starts
    258              * a token: the byte before it is not a letter, a digit or "_".
    259              *
    260              * @param string $section The condition section
    261              * @param int    $quote   The byte offset of the string's opening quote
    262              */
    263             private static function isRaw(string $section, int $quote): bool
    264             {
+   265    37x          $prefix = $section[$quote - 1] ?? '';
    266
+   267    37x          if ('r' !== $prefix && 'R' !== $prefix) {
+   268    34x              return false;
    269                 }
    270
+   271     5x          $before = $quote - 2;
    272
+   273     5x          if (0 <= $before && ('b' === $section[$before] || 'B' === $section[$before])) {
+   274     1x              --$before;
    275                 }
    276
+   277     5x          return 0 > $before || 1 !== strspn($section[$before], self::WORD_BYTES);
    278             }
    279
    280             /**
    281              * Measure the line break that starts at a byte.
    282              *
    283              * @param  string $section The condition section
    284              * @param  int    $offset  The byte offset to measure from
    285              * @return int    2 for a carriage return then a line feed, 1 for either alone, and 0 for any other byte or the end
    286              *                of the section
    287              */
    288             private static function lineBreakLength(string $section, int $offset): int
    289             {
+   290   116x          return 1 === preg_match(self::LINE_BREAK_AT, $section, $match, 0, $offset) ? strlen($match[0]) : 0;
    291             }
    292
    293             /**
    294              * Parse a condition's parameter list into the map of parameter types the API takes, keyed by parameter name.
    295              *
    296              * Parameters are separated by commas, each written `name: type`, where the name is an identifier that is not a
    297              * parameter type word, where the type is one of bool, string, int, uint, double, duration, timestamp and ipaddress,
    298              * or a list or map of one of them (for example list<string>). Text of only whitespace is a condition without
    299              * parameters; an empty declaration, such as the one a leading or trailing comma leaves, is refused.
    300              *
    301              * @param string $condition The condition's name, for error messages (for example 'in_region')
    302              * @param string $text      The text between the parentheses (for example 'allowed: list<string>, region: string')
    303              *
    304              * @throws ClientThrowable          If a parameter is not written as a name and a type, or a name is used twice
    305              * @throws InvalidArgumentException If translation parameters are invalid
    306              * @throws ReflectionException      If exception location capture fails
    307              *
    308              * @return array<string, array<string, mixed>>
    309              */
    310             private static function parseParameters(string $condition, string $text): array
    311             {
+   312   101x          $parameters = [];
    313
+   314   101x          if ('' === trim($text, self::WHITESPACE)) {
+   315     7x              return $parameters;
    316                 }
    317
+   318    96x          foreach (explode(',', $text) as $declaration) {
+   319    96x              $declaration = trim($declaration, self::WHITESPACE);
    320
+   321    96x              if (1 !== preg_match(self::PARAMETER_PATTERN, $declaration, $m)) {
+   322    23x                  $message = Translator::trans(
+   323    23x                      Messages::DSL_INVALID_CONDITION_PARAMETER,
+   324    23x                      ['condition' => $condition, 'parameter' => self::printable($declaration)],
+   325    23x                  );
    326
+   327    23x                  throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    328                     }
    329
+   330    74x              [, $name, $type] = $m;
    331
+   332    74x              if (isset($parameters[$name])) {
+   333     1x                  $message = Translator::trans(
+   334     1x                      Messages::DSL_DUPLICATE_CONDITION_PARAMETER,
+   335     1x                      ['condition' => $condition, 'parameter' => $name],
+   336     1x                  );
    337
+   338     1x                  throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    339                     }
    340
+   341    74x              $generic = strpos($type, '<');
    342
+   343    74x              $parameters[$name] = false === $generic
+   344    71x                  ? ['type_name' => self::TYPE_NAME_PREFIX . strtoupper($type)]
+   345    10x                  : [
+   346    10x                      'type_name' => self::TYPE_NAME_PREFIX . strtoupper(substr($type, 0, $generic)),
+   347    10x                      'generic_types' => [
+   348    10x                          ['type_name' => self::TYPE_NAME_PREFIX . strtoupper(substr($type, $generic + 1, -1))],
+   349    10x                      ],
+   350    10x                  ];
    351                 }
    352
+   353    72x          return $parameters;
    354             }
    355
    356             /**
    357              * Read one block, from its `condition` keyword to the "}" that closes its expression.
    358              *
    359              * @param string $section The condition section
    360              * @param int    $start   The byte offset of the block's `condition` keyword
    361              *
    362              * @throws ClientThrowable          If the block cannot be read or a parameter is invalid
    363              * @throws InvalidArgumentException If translation parameters are invalid
    364              * @throws ReflectionException      If exception location capture fails
    365              *
    366              * @return array{
    367              *     0: array{name: string, expression: string, parameters: array<string, array<string, mixed>>},
    368              *     1: int,
    369              * } The condition, and the byte offset after its closing brace
    370              */
    371             private static function readBlock(string $section, int $start): array
    372             {
+   373   139x          if (1 !== preg_match(self::HEADER_PATTERN, $section, $m, 0, $start)) {
+   374    30x              self::refuse($section, $start);
    375                 }
    376
+   377   116x          $name = $m[1];
+   378   116x          $open = $start + strlen($m[0]);
+   379   116x          [$close, $list] = self::readParameterList($section, $start, $open);
+   380   115x          $brace = self::skipComments($section, $close + 1);
    381
+   382   115x          if ('{' !== ($section[$brace] ?? '')) {
+   383     2x              self::refuse($section, $start);
    384                 }
    385
+   386   113x          [$expression, $end] = self::readExpression($section, $start, $brace + 1);
+   387   101x          $parameters = self::parseParameters($name, $list);
    388
+   389    77x          return [['name' => $name, 'expression' => $expression, 'parameters' => $parameters], $end];
    390             }
    391
    392             /**
    393              * Read an expression from the byte after its "{" to the "}" that closes it.
    394              *
    395              * @param string $section The condition section
    396              * @param int    $block   The byte offset of the block's `condition` keyword, for error messages
    397              * @param int    $start   The byte offset after the expression's opening brace
    398              *
    399              * @throws ClientThrowable          If a string or brace is not closed before the end of the section
    400              * @throws InvalidArgumentException If translation parameters are invalid
    401              * @throws ReflectionException      If exception location capture fails
    402              *
    403              * @return array{0: string, 1: int} The expression, trimmed and without its "#" comments, and the byte offset
    404              *                                  after the closing brace
    405              */
    406             private static function readExpression(string $section, int $block, int $start): array
    407             {
+   408   113x          $length = strlen($section);
+   409   113x          $depth = 1;
+   410   113x          $expression = '';
+   411   113x          $kept = $start;
+   412   113x          $offset = $start;
    413
+   414   113x          while (true) {
+   415   113x              $offset += strcspn($section, self::SIGNIFICANT, $offset);
    416
+   417   113x              if ($offset >= $length) {
+   418     2x                  self::refuse($section, $block);
    419                     }
    420
+   421   113x              $byte = $section[$offset];
    422
+   423   113x              if ('{' === $byte) {
+   424     4x                  ++$depth;
+   425     4x                  ++$offset;
+   426   113x              } elseif ('}' === $byte) {
+   427   102x                  if (0 === --$depth) {
+   428   101x                      $expression .= substr($section, $kept, $offset - $kept);
    429
+   430   101x                      return [trim($expression, self::WHITESPACE), $offset + 1];
    431                         }
    432
+   433     4x                  ++$offset;
+   434    48x              } elseif ('"' === $byte || "'" === $byte) {
+   435    37x                  $offset = self::skipString($section, $block, $offset);
+   436    13x              } elseif ('/' === $byte && '/' !== ($section[$offset + 1] ?? '')) {
    437                         ++$offset;
    438                     } else {
+   439    13x                  $lineEnd = $offset + strcspn($section, self::LINE_BREAKS, $offset);
    440
+   441    13x                  if ($lineEnd >= $length) {
+   442     2x                      self::refuse($section, $block);
    443                         }
    444
+   445    11x                  if ('#' === $byte) {
+   446     9x                      $end = $offset;
    447
+   448     9x                      while ($end > $kept && str_contains(self::BLANK, $section[$end - 1])) {
+   449     9x                          --$end;
    450                             }
    451
+   452     9x                      $expression .= substr($section, $kept, $end - $kept);
+   453     9x                      $kept = str_contains(self::LINE_BREAKS, $section[$end - 1])
+   454     8x                          ? $lineEnd + self::lineBreakLength($section, $lineEnd)
+   455     3x                          : $lineEnd;
    456                         }
    457
+   458    11x                  $offset = $lineEnd;
    459                     }
    460                 }
    461             }
    462
    463             /**
    464              * Read a block's parameter list up to the ")" that ends it, without its "#" comments.
    465              *
    466              * A line whose text starts with "#" is dropped with the line break that ends it, so a ")" in it does not end the
    467              * list, and a trailing comment, a blank then "#" and the rest of the line, is removed from the others. Lines are
    468              * split at every line break LINE_BREAK_PATTERN reads, and the text keeps each line break as it was written.
    469              *
    470              * @param string $section The condition section
    471              * @param int    $block   The byte offset of the block's `condition` keyword, for error messages
    472              * @param int    $open    The byte offset after the parameter list's "("
    473              *
    474              * @throws ClientThrowable          If the parameter list is not closed
    475              * @throws InvalidArgumentException If translation parameters are invalid
    476              * @throws ReflectionException      If exception location capture fails
    477              *
    478              * @return array{0: int, 1: string} The byte offset of the ")", and the text before it without its comments (for
    479              *                                  example "\n  region: string\n" for "(\n  # where\n  region: string\n)")
    480              */
    481             private static function readParameterList(string $section, int $block, int $open): array
    482             {
+   483   116x          $length = strlen($section);
+   484   116x          $offset = $open;
+   485   116x          $text = '';
    486
+   487   116x          while ($offset < $length) {
+   488   116x              $lineEnd = $offset + strcspn($section, self::LINE_BREAKS, $offset);
+   489   116x              $next = $lineEnd + self::lineBreakLength($section, $lineEnd);
+   490   116x              $line = substr($section, $offset, $lineEnd - $offset);
    491
+   492   116x              if (! str_starts_with(ltrim($line, self::BLANK), '#')) {
+   493   116x                  $line = self::withoutTrailingComment($line);
+   494   116x                  $close = strpos($line, ')');
    495
+   496   116x                  if (false !== $close) {
+   497   115x                      return [$offset + $close, $text . substr($line, 0, $close)];
    498                         }
    499
+   500    20x                  $text .= $line . substr($section, $lineEnd, $next - $lineEnd);
    501                     }
    502
+   503    20x              $offset = $next;
    504                 }
    505
+   506     1x          self::refuse($section, $block);
    507             }
    508
    509             /**
    510              * Throw the error for a block that cannot be read, quoting the line, trimmed, that holds the given byte.
    511              *
    512              * @param string $section The condition section
    513              * @param int    $offset  A byte offset on the line to quote
    514              *
    515              * @throws ClientThrowable          Always
    516              * @throws InvalidArgumentException If translation parameters are invalid
    517              * @throws ReflectionException      If exception location capture fails
    518              */
    519             private static function refuse(string $section, int $offset): never
    520             {
+   521    45x          $start = $offset - strcspn(strrev(substr($section, 0, $offset)), self::LINE_BREAKS);
+   522    45x          $end = $offset + strcspn($section, self::LINE_BREAKS, $offset);
+   523    45x          $line = substr($section, $start, $end - $start);
+   524    45x          $condition = self::printable(trim($line, self::WHITESPACE));
+   525    45x          $message = Translator::trans(Messages::DSL_INVALID_CONDITION, ['condition' => $condition]);
    526
+   527    45x          throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    528             }
    529
    530             /**
    531              * Skip blanks, line breaks and "#" comments, each of which runs to a carriage return or a line feed.
    532              *
    533              * @param  string $section The condition section
    534              * @param  int    $offset  The byte offset to start from
    535              * @return int    The byte offset of the next byte that is neither, or the length of the section
    536              */
    537             private static function skipComments(string $section, int $offset): int
    538             {
+   539   393x          $length = strlen($section);
    540
+   541   393x          while ($offset < $length) {
+   542   140x              $offset += strspn($section, self::WHITESPACE, $offset);
    543
+   544   140x              if ('#' !== ($section[$offset] ?? '')) {
+   545   140x                  return $offset;
    546                     }
    547
+   548     9x              $offset += strcspn($section, self::LINE_BREAKS, $offset);
    549                 }
    550
+   551   321x          return $offset;
    552             }
    553
    554             /**
    555              * Skip a CEL string literal, from its opening quote to the byte after its closing one.
    556              *
    557              * A string in "..." or '...' ends at its line: as in CEL, a line break or a carriage return before its closing
    558              * quote leaves it unterminated. One in triple quotes may span lines. A backslash escapes the
    559              * next byte, except in a raw string.
    560              *
    561              * @param string $section The condition section
    562              * @param int    $block   The byte offset of the block's `condition` keyword, for error messages
    563              * @param int    $quote   The byte offset of the opening quote
    564              *
    565              * @throws ClientThrowable          If the string is not closed
    566              * @throws InvalidArgumentException If translation parameters are invalid
    567              * @throws ReflectionException      If exception location capture fails
    568              */
    569             private static function skipString(string $section, int $block, int $quote): int
    570             {
+   571    37x          $length = strlen($section);
+   572    37x          $mark = $section[$quote];
+   573    37x          $raw = self::isRaw($section, $quote);
+   574    37x          $delimiter = str_repeat($mark, 3);
+   575    37x          $triple = $delimiter === substr($section, $quote, 3);
+   576    37x          $stops = $mark . ($raw ? '' : '\\') . ($triple ? '' : self::LINE_BREAKS);
+   577    37x          $offset = $quote + ($triple ? 3 : 1);
    578
+   579    37x          while (true) {
+   580    37x              $offset += strcspn($section, $stops, $offset);
    581
+   582    37x              if ($offset >= $length || str_contains(self::LINE_BREAKS, $section[$offset])) {
+   583     7x                  self::refuse($section, $block);
    584                     }
    585
+   586    30x              $byte = $section[$offset];
    587
+   588    30x              if ('\\' === $byte) {
+   589     7x                  if (! $triple && ($offset + 1 >= $length || str_contains(self::LINE_BREAKS, $section[$offset + 1]))) {
+   590     2x                      self::refuse($section, $block);
    591                         }
    592
+   593     5x                  $offset += 2;
+   594    28x              } elseif (! $triple) {
+   595    24x                  return $offset + 1;
+   596     6x              } elseif ($delimiter === substr($section, $offset, 3)) {
+   597     6x                  return $offset + 3;
    598                     } else {
    599                         ++$offset;
    600                     }
    601                 }
    602             }
    603
    604             /**
    605              * Remove a trailing comment from a line of a parameter list: a blank, then "#" and the rest of the line.
    606              *
    607              * A "#" with no blank before it, as in `x: int#c`, does not start a comment, so the parameter is refused.
    608              *
    609              * @param  string $line One line of a parameter list, without its line break (for example '  x: int # why')
    610              * @return string The line up to the blank before its comment (for example '  x: int')
    611              */
    612             private static function withoutTrailingComment(string $line): string
    613             {
+   614   116x          $hash = strpos($line, '#');
    615
+   616   116x          while (false !== $hash) {
+   617    11x              if (0 < $hash && str_contains(self::BLANK, $line[$hash - 1])) {
+   618    10x                  return substr($line, 0, $hash - 1);
    619                     }
    620
+   621     2x              $hash = strpos($line, '#', $hash + 1);
    622                 }
    623
+   624   113x          return $line;
    625             }
    626
    627             /**
    628              * Write the type of a condition parameter as the DSL writes it, such as `string` or `list<string>`.
    629              *
    630              * The type is its TypeName value without TYPE_NAME_, in lower case; a list or a map is followed by its first
    631              * generic type in angle brackets. A type the DSL cannot express is written by the same rule, so
    632              * TypeName::ANY is written `any` and a list without a generic type `list`, which read() refuses.
    633              *
    634              * @param ConditionParameterInterface $parameter The parameter's type (for example a TypeName::LIST of STRING)
    635              */
    636             private static function writeParameterType(ConditionParameterInterface $parameter): string
    637             {
+   638     6x          $prefix = strlen(self::TYPE_NAME_PREFIX);
+   639     6x          $typeName = $parameter->getTypeName();
+   640     6x          $type = strtolower(substr($typeName->value, $prefix));
+   641     6x          $genericType = $parameter->getGenericTypes()?->first();
    642
+   643     6x          if (! $typeName->isCollection() || ! $genericType instanceof ConditionParameterInterface) {
+   644     5x              return $type;
    645                 }
    646
+   647     4x          return $type . '<' . strtolower(substr($genericType->getTypeName()->value, $prefix)) . '>';
    648             }
    649         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
