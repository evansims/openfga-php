[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Translation](README.md) / `Translator.php`

# `src/Translation/Translator.php`

**100.0%** of lines covered: 75 of 75.

[View on GitHub](https://github.com/evansims/openfga-php/blob/12897fd0d599f066eb4551cf913e92e71111294b/src/Translation/Translator.php) at `12897fd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#180 test: reset the translator before every test, and quiet the snippet report](https://github.com/evansims/openfga-php/pull/180) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Translation;
      6
      7         use Exception;
      8         use InvalidArgumentException;
      9         use OpenFGA\Exceptions\{ClientError, ClientThrowable};
     10         use OpenFGA\{Language, Messages};
     11         use Override;
     12         use ReflectionException;
     13
     14         use function array_key_exists;
     15         use function array_merge;
     16         use function basename;
     17         use function dirname;
     18         use function file_exists;
     19         use function glob;
     20         use function is_array;
     21         use function is_object;
     22         use function is_scalar;
     23         use function is_string;
     24         use function method_exists;
     25         use function preg_match;
     26         use function preg_replace_callback;
     27         use function sprintf;
     28
     29         /**
     30          * Translation service for OpenFGA SDK messages.
     31          *
     32          * This implementation provides centralized message translation with parameter
     33          * substitution without external dependencies. It supports multiple locales,
     34          * domain-based organization, and automatic fallback to default locale when
     35          * translations are missing.
     36          *
     37          * The service uses a singleton pattern to maintain translation state across the
     38          * application lifecycle and supports parameter substitution using %parameter%
     39          * placeholder format for compatibility with existing message definitions.
     40          *
     41          * @see Messages For available message constants and keys
     42          */
     43         final class Translator implements TranslatorInterface
     44         {
     45             private static string $defaultLocale = 'en';
     46
     47             private static bool $initialized = false;
     48
     49             /**
     50              * @var array<string, array<string, array<string, mixed>>>
     51              */
     52             private static array $translations = [];
     53
     54             /**
     55              * @inheritDoc
     56              *
     57              * @throws ClientThrowable          If format is unsupported or translation file is not found
     58              * @throws InvalidArgumentException If message translation parameters are invalid
     59              * @throws ReflectionException      If exception location capture fails
     60              */
     61             #[Override]
     62             public static function addResource(string $format, string $resource, string $locale, string $domain = 'messages'): void
     63             {
+    64  1802x          if ('yaml' !== $format) {
     65                     throw ClientError::Configuration->exception(context: ['message' => self::trans(Messages::TRANSLATION_UNSUPPORTED_FORMAT, ['format' => $format])]);
     66                 }
     67
+    68  1802x          if (! file_exists($resource)) {
     69                     throw ClientError::Configuration->exception(context: ['message' => self::trans(Messages::TRANSLATION_FILE_NOT_FOUND, ['resource' => $resource])]);
     70                 }
     71
+    72  1802x          $data = YamlParser::parseFile($resource);
+    73  1802x          self::addTranslations($data, $locale, $domain);
     74             }
     75
     76             /**
     77              * @inheritDoc
     78              */
     79             #[Override]
     80             public static function getDefaultLanguage(): Language
     81             {
+    82     2x          return Language::fromLocale(self::$defaultLocale) ?? Language::default();
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public static function getDefaultLocale(): string
     90             {
+    91   538x          return self::$defaultLocale;
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public static function has(Messages $message, ?string $locale = null): bool
     99             {
+   100     5x          self::ensureInitialized();
+   101     5x          $locale ??= self::$defaultLocale;
    102
+   103     5x          return null !== self::getTranslation($message->key(), $locale, 'messages');
    104             }
    105
    106             /**
    107              * @inheritDoc
    108              */
    109             #[Override]
    110             public static function reset(): void
    111             {
+   112  5631x          self::$translations = [];
+   113  5631x          self::$initialized = false;
    114             }
    115
    116             /**
    117              * @inheritDoc
    118              */
    119             #[Override]
    120             public static function setDefaultLanguage(Language $language): void
    121             {
+   122  5631x          self::$defaultLocale = $language->locale();
    123             }
    124
    125             /**
    126              * @inheritDoc
    127              */
    128             #[Override]
    129             public static function setDefaultLocale(string $locale): void
    130             {
+   131   547x          self::$defaultLocale = $locale;
    132             }
    133
    134             /**
    135              * @inheritDoc
    136              */
    137             #[Override]
    138             public static function trans(Messages $message, array $parameters = [], ?Language $language = null): string
    139             {
+   140  1796x          $locale = $language instanceof Language ? $language->locale() : null;
    141
    142                 // Convert parameter keys to %key% format
    143                 /** @var array<string, mixed> $formattedParameters */
+   144  1796x          $formattedParameters = [];
    145
    146                 /** @var mixed $value */
+   147  1796x          foreach ($parameters as $key => $value) {
+   148  1071x              $formattedKey = str_starts_with($key, '%') && str_ends_with($key, '%') ? $key : sprintf('%%%s%%', $key);
    149                     // Assign mixed parameter value to translation parameters array
+   150  1071x              self::assignMixed($formattedParameters, $formattedKey, $value);
    151                 }
    152
+   153  1796x          return self::translate($message->key(), $formattedParameters, 'messages', $locale);
    154             }
    155
    156             /**
    157              * @inheritDoc
    158              */
    159             #[Override]
    160             public static function transKey(string $key, array $parameters = [], ?string $locale = null): string
    161             {
+   162     4x          return self::translate($key, $parameters, 'messages', $locale);
    163             }
    164
    165             /**
    166              * Add translations from an array.
    167              *
    168              * @param array<string, mixed> $translations The translation data
    169              * @param string               $locale       The locale for these translations
    170              * @param string               $domain       The translation domain
    171              */
    172             private static function addTranslations(array $translations, string $locale, string $domain = 'messages'): void
    173             {
+   174  1802x          if (! array_key_exists($locale, self::$translations)) {
+   175  1802x              self::$translations[$locale] = [];
    176                 }
    177
+   178  1802x          if (! array_key_exists($domain, self::$translations[$locale])) {
+   179  1802x              self::$translations[$locale][$domain] = [];
    180                 }
    181
+   182  1802x          self::$translations[$locale][$domain] = self::flattenArray($translations);
    183             }
    184
    185             /**
    186              * Safely assign a mixed value to an array to satisfy Psalm.
    187              *
    188              * @param array<string, mixed> $array The target array
    189              * @param string               $key   The array key
    190              * @param mixed                $value The value to assign
    191              *
    192              * @psalm-suppress MixedAssignment
    193              */
    194             private static function assignMixed(array &$array, string $key, mixed $value): void
    195             {
+   196  1071x          $array[$key] = $value;
    197             }
    198
    199             /**
    200              * Ensure the translation system is initialized with available translation files.
    201              *
    202              * Lazy-loads translation files from the translations directory and maintains
    203              * the singleton pattern to ensure consistent translation state across all
    204              * method calls. Skips any translation file that cannot be loaded, so lookups fall
    205              * back to the default locale and then to the message key instead of throwing.
    206              */
    207             private static function ensureInitialized(): void
    208             {
+   209  1802x          if (self::$initialized) {
+   210   824x              return;
    211                 }
    212
+   213  1802x          self::$initialized = true;
    214
    215                 // Load available translations
+   216  1802x          $translationsDir = dirname(__DIR__, 2) . '/translations';
    217
    218                 // Dynamically discover all available translation files
+   219  1802x          $translationFiles = glob($translationsDir . '/messages.*.yaml');
    220
+   221  1802x          if (is_array($translationFiles)) {
+   222  1802x              foreach ($translationFiles as $translationFile) {
    223                         // Extract locale from filename (messages.locale.yaml)
+   224  1802x                  $filename = basename($translationFile);
    225
+   226  1802x                  if (1 === preg_match('/^messages\.([a-z]{2}(?:[_-][A-Z]{2})?)\.yaml$/', $filename, $matches)) {
+   227  1802x                      $locale = $matches[1];
    228
    229                             try {
+   230  1802x                          self::addResource('yaml', $translationFile, $locale);
+   231     2x                      } catch (ClientThrowable | Exception) {
+   232     2x                          continue;
    233                             }
    234                         }
    235                     }
    236                 }
    237             }
    238
    239             /**
    240              * Flatten a nested array into dot notation keys.
    241              *
    242              * @param  array<string, mixed> $array  The array to flatten
    243              * @param  string               $prefix The key prefix
    244              * @return array<string, mixed> The flattened array
    245              *
    246              * @psalm-suppress MixedAssignment
    247              * @psalm-suppress DocblockTypeContradiction
    248              */
    249             private static function flattenArray(array $array, string $prefix = ''): array
    250             {
    251                 /** @var array<string, mixed> $result */
+   252  1802x          $result = [];
    253
+   254  1802x          foreach ($array as $key => $value) {
+   255  1802x              if (! is_string($key)) {
    256                         continue; // Skip non-string keys
    257                     }
    258
+   259  1802x              $newKey = '' === $prefix ? $key : sprintf('%s.%s', $prefix, $key);
    260
+   261  1802x              if (is_array($value)) {
    262                         /** @var array<string, mixed> $value */
+   263  1802x                  $result = array_merge($result, self::flattenArray($value, $newKey));
    264                     } else {
+   265  1802x                  $result[$newKey] = $value;
    266                     }
    267                 }
    268
+   269  1802x          return $result;
    270             }
    271
    272             /**
    273              * Get a translation for a specific key, locale, and domain.
    274              *
    275              * @param  string      $key    The translation key
    276              * @param  string      $locale The locale
    277              * @param  string      $domain The domain
    278              * @return string|null The translation or null if not found
    279              */
    280             private static function getTranslation(string $key, string $locale, string $domain): ?string
    281             {
+   282  1802x          if (! array_key_exists($locale, self::$translations)) {
+   283     3x              return null;
    284                 }
    285
+   286  1801x          if (! array_key_exists($domain, self::$translations[$locale])) {
    287                     return null;
    288                 }
    289
+   290  1801x          if (! array_key_exists($key, self::$translations[$locale][$domain])) {
    291                     return null;
    292                 }
    293
    294                 /** @var mixed $translation */
+   295  1801x          $translation = self::$translations[$locale][$domain][$key];
    296
+   297  1801x          return is_string($translation) ? $translation : null;
    298             }
    299
    300             /**
    301              * Substitute parameters in a translation string.
    302              *
    303              * @param  string               $translation The translation string
    304              * @param  array<string, mixed> $parameters  The parameters to substitute
    305              * @return string               The translation with substituted parameters
    306              *
    307              * @psalm-suppress PossiblyUndefinedIntArrayOffset
    308              */
    309             private static function substituteParameters(string $translation, array $parameters): string
    310             {
+   311  1799x          if ([] === $parameters) {
+   312   736x              return $translation;
    313                 }
    314
+   315  1071x          $result = preg_replace_callback('/%%?([^%]+)%%?/', static function ($matches) use ($parameters) {
+   316   839x              $paramName = $matches[1];
    317
    318                     // Try with % wrapper first
+   319   839x              $wrappedKey = sprintf('%%%s%%', $paramName);
    320
+   321   839x              if (array_key_exists($wrappedKey, $parameters)) {
    322                         /** @var mixed $value */
+   323   826x                  $value = $parameters[$wrappedKey];
    324
+   325   826x                  return is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
+   326   826x                      ? (string) $value
+   327   826x                      : $matches[0];
    328                     }
    329
    330                     // Try without % wrapper
+   331    15x              if (array_key_exists($paramName, $parameters)) {
    332                         /** @var mixed $value */
    333                         $value = $parameters[$paramName];
    334
    335                         return is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
    336                             ? (string) $value
    337                             : $matches[0];
    338                     }
    339
    340                     // Return original if parameter not found
+   341    15x              return $matches[0];
+   342  1071x          }, $translation);
    343
+   344  1071x          return $result ?? $translation;
    345             }
    346
    347             /**
    348              * Translate a message key with optional parameters.
    349              *
    350              * @param  string               $key        The translation key (dot notation)
    351              * @param  array<string, mixed> $parameters Parameters for substitution
    352              * @param  string               $domain     The translation domain
    353              * @param  string|null          $locale     The locale to use (null for default)
    354              * @return string               The translated message or the key if translation not found
    355              */
    356             private static function translate(string $key, array $parameters = [], string $domain = 'messages', ?string $locale = null): string
    357             {
+   358  1799x          self::ensureInitialized();
    359
+   360  1799x          $locale ??= self::$defaultLocale;
    361
    362                 // Try to get translation for requested locale
+   363  1799x          $translation = self::getTranslation($key, $locale, $domain);
    364
    365                 // Fallback to default locale if not found and different from requested
+   366  1799x          if (null === $translation && $locale !== self::$defaultLocale) {
+   367     1x              $translation = self::getTranslation($key, self::$defaultLocale, $domain);
    368                 }
    369
    370                 // If still not found, return the key
+   371  1799x          if (null === $translation) {
+   372     1x              return $key;
    373                 }
    374
    375                 // Substitute parameters
+   376  1799x          return self::substituteParameters($translation, $parameters);
    377             }
    378         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
