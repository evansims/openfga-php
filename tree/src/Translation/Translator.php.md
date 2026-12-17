[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Translation](README.md) / `Translator.php`

# `src/Translation/Translator.php`

**100.0%** of lines covered: 82 of 82.

[View on GitHub](https://github.com/evansims/openfga-php/blob/9d3477502c4c570a6fea888ea652f0999e93df90/src/Translation/Translator.php) at `9d34775`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-17 | no change | 100.0% | [#182 fix: merge added translation resources, and restore English on reset](https://github.com/evansims/openfga-php/pull/182) |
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
     14         use function array_combine;
     15         use function array_key_exists;
     16         use function array_keys;
     17         use function array_map;
     18         use function array_merge;
     19         use function array_replace;
     20         use function basename;
     21         use function dirname;
     22         use function file_exists;
     23         use function glob;
     24         use function is_array;
     25         use function is_object;
     26         use function is_scalar;
     27         use function is_string;
     28         use function method_exists;
     29         use function preg_match;
     30         use function preg_replace_callback;
     31         use function sprintf;
     32
     33         /**
     34          * Translation service for OpenFGA SDK messages.
     35          *
     36          * This implementation provides centralized message translation with parameter
     37          * substitution without external dependencies. It supports multiple locales,
     38          * domain-based organization, and automatic fallback to default locale when
     39          * translations are missing.
     40          *
     41          * The service uses a singleton pattern to maintain translation state across the
     42          * application lifecycle and supports parameter substitution using %parameter%
     43          * placeholder format for compatibility with existing message definitions.
     44          *
     45          * @see Messages For available message constants and keys
     46          */
     47         final class Translator implements TranslatorInterface
     48         {
     49             /**
     50              * @var array<string, array<string, mixed>>
     51              */
     52             private static array $bundled = [];
     53
     54             private static string $defaultLocale = 'en';
     55
     56             private static bool $initialized = false;
     57
     58             /**
     59              * @var array<string, array<string, array<string, mixed>>>
     60              */
     61             private static array $translations = [];
     62
     63             /**
     64              * @inheritDoc
     65              *
     66              * @throws ClientThrowable          If format is unsupported or translation file is not found
     67              * @throws InvalidArgumentException If message translation parameters are invalid
     68              * @throws ReflectionException      If exception location capture fails
     69              */
     70             #[Override]
     71             public static function addResource(string $format, string $resource, string $locale, string $domain = 'messages'): void
     72             {
+    73    13x          if ('yaml' !== $format) {
     74                     throw ClientError::Configuration->exception(context: ['message' => self::trans(Messages::TRANSLATION_UNSUPPORTED_FORMAT, ['format' => $format])]);
     75                 }
     76
+    77    13x          if (! file_exists($resource)) {
     78                     throw ClientError::Configuration->exception(context: ['message' => self::trans(Messages::TRANSLATION_FILE_NOT_FOUND, ['resource' => $resource])]);
     79                 }
     80
+    81    13x          self::ensureInitialized();
+    82    13x          self::addTranslations(self::flattenArray(YamlParser::parseFile($resource)), $locale, $domain);
     83             }
     84
     85             /**
     86              * @inheritDoc
     87              */
     88             #[Override]
     89             public static function getDefaultLanguage(): Language
     90             {
+    91     3x          return Language::fromLocale(self::$defaultLocale) ?? Language::default();
     92             }
     93
     94             /**
     95              * @inheritDoc
     96              */
     97             #[Override]
     98             public static function getDefaultLocale(): string
     99             {
+   100   539x          return self::$defaultLocale;
    101             }
    102
    103             /**
    104              * @inheritDoc
    105              */
    106             #[Override]
    107             public static function has(Messages $message, ?string $locale = null): bool
    108             {
+   109     6x          self::ensureInitialized();
+   110     6x          $locale ??= self::$defaultLocale;
    111
+   112     6x          return null !== self::getTranslation($message->key(), $locale, 'messages');
    113             }
    114
    115             /**
    116              * @inheritDoc
    117              */
    118             #[Override]
    119             public static function reset(): void
    120             {
+   121  5637x          self::$translations = [];
+   122  5637x          self::$initialized = false;
+   123  5637x          self::$defaultLocale = Language::default()->locale();
    124             }
    125
    126             /**
    127              * @inheritDoc
    128              */
    129             #[Override]
    130             public static function setDefaultLanguage(Language $language): void
    131             {
+   132  5637x          self::$defaultLocale = $language->locale();
    133             }
    134
    135             /**
    136              * @inheritDoc
    137              */
    138             #[Override]
    139             public static function setDefaultLocale(string $locale): void
    140             {
+   141   547x          self::$defaultLocale = $locale;
    142             }
    143
    144             /**
    145              * @inheritDoc
    146              */
    147             #[Override]
    148             public static function trans(Messages $message, array $parameters = [], ?Language $language = null): string
    149             {
+   150  1802x          $locale = $language instanceof Language ? $language->locale() : null;
    151
+   152  1802x          $formattedParameters = array_combine(
+   153  1802x              array_map(
+   154  1802x                  static fn (string $key): string => str_starts_with($key, '%') && str_ends_with($key, '%')
+   155     5x                      ? $key
+   156  1071x                      : sprintf('%%%s%%', $key),
+   157  1802x                  array_keys($parameters),
+   158  1802x              ),
+   159  1802x              $parameters,
+   160  1802x          );
    161
+   162  1802x          return self::translate($message->key(), $formattedParameters, 'messages', $locale);
    163             }
    164
    165             /**
    166              * @inheritDoc
    167              */
    168             #[Override]
    169             public static function transKey(string $key, array $parameters = [], ?string $locale = null): string
    170             {
+   171     6x          return self::translate($key, $parameters, 'messages', $locale);
    172             }
    173
    174             /**
    175              * Merge flattened translations over those already loaded for a locale and domain.
    176              *
    177              * Keys in the new translations replace the same keys already loaded, and every other
    178              * loaded key is kept, so the most recently added translations win key by key.
    179              *
    180              * @param array<string, mixed> $translations The flattened translation data, keyed in dot notation
    181              * @param string               $locale       The locale for these translations
    182              * @param string               $domain       The translation domain
    183              */
    184             private static function addTranslations(array $translations, string $locale, string $domain = 'messages'): void
    185             {
+   186  1808x          self::$translations[$locale][$domain] = array_replace(
+   187  1808x              self::$translations[$locale][$domain] ?? [],
+   188  1808x              $translations,
+   189  1808x          );
    190             }
    191
    192             /**
    193              * Get the flattened messages of a bundled translation file, parsing it only once per request,
    194              * or once per worker in long-running runtimes.
    195              *
    196              * The parsed messages last as long as the static state does, and `reset()` keeps them, so
    197              * reinitializing the translator copies them instead of reading the file again. A file that
    198              * cannot be loaded is not cached, so the next initialization tries it again.
    199              *
    200              * @param  string                    $translationFile The path to the bundled translation file
    201              * @return array<string, mixed>|null The flattened messages, or null if the file cannot be loaded
    202              */
    203             private static function bundledTranslations(string $translationFile): ?array
    204             {
+   205  1808x          if (array_key_exists($translationFile, self::$bundled)) {
+   206  1808x              return self::$bundled[$translationFile];
    207                 }
    208
    209                 try {
+   210     2x              return self::$bundled[$translationFile] = self::flattenArray(YamlParser::parseFile($translationFile));
+   211     2x          } catch (ClientThrowable | Exception) {
+   212     2x              return null;
    213                 }
    214             }
    215
    216             /**
    217              * Ensure the translation system is initialized with available translation files.
    218              *
    219              * Lazy-loads translation files from the translations directory and maintains
    220              * the singleton pattern to ensure consistent translation state across all
    221              * method calls. Skips any translation file that cannot be loaded, so lookups fall
    222              * back to the default locale and then to the message key instead of throwing.
    223              */
    224             private static function ensureInitialized(): void
    225             {
+   226  1808x          if (self::$initialized) {
+   227   831x              return;
    228                 }
    229
+   230  1808x          self::$initialized = true;
    231
+   232  1808x          $translationFiles = glob(dirname(__DIR__, 2) . '/translations/messages.*.yaml');
    233
+   234  1808x          if (! is_array($translationFiles)) {
    235                     return;
    236                 }
    237
+   238  1808x          foreach ($translationFiles as $translationFile) {
+   239  1808x              if (1 === preg_match('/^messages\.([a-z]{2}(?:[_-][A-Z]{2})?)\.yaml$/', basename($translationFile), $matches)) {
+   240  1808x                  $translations = self::bundledTranslations($translationFile);
    241
+   242  1808x                  if (null !== $translations) {
+   243  1808x                      self::addTranslations($translations, $matches[1]);
    244                         }
    245                     }
    246                 }
    247             }
    248
    249             /**
    250              * Flatten a nested array into dot notation keys.
    251              *
    252              * @param  array<string, mixed> $array  The array to flatten
    253              * @param  string               $prefix The key prefix
    254              * @return array<string, mixed> The flattened array
    255              *
    256              * @psalm-suppress MixedAssignment
    257              * @psalm-suppress DocblockTypeContradiction
    258              */
    259             private static function flattenArray(array $array, string $prefix = ''): array
    260             {
    261                 /** @var array<string, mixed> $result */
+   262    13x          $result = [];
    263
+   264    13x          foreach ($array as $key => $value) {
+   265    13x              if (! is_string($key)) {
    266                         continue;
    267                     }
    268
+   269    13x              $newKey = '' === $prefix ? $key : sprintf('%s.%s', $prefix, $key);
    270
+   271    13x              if (is_array($value)) {
    272                         /** @var array<string, mixed> $value */
+   273    13x                  $result = array_merge($result, self::flattenArray($value, $newKey));
    274                     } else {
+   275    13x                  $result[$newKey] = $value;
    276                     }
    277                 }
    278
+   279    13x          return $result;
    280             }
    281
    282             /**
    283              * Get a translation for a specific key, locale, and domain.
    284              *
    285              * @param  string      $key    The translation key
    286              * @param  string      $locale The locale
    287              * @param  string      $domain The domain
    288              * @return string|null The translation or null if not found
    289              */
    290             private static function getTranslation(string $key, string $locale, string $domain): ?string
    291             {
+   292  1808x          if (! array_key_exists($locale, self::$translations)) {
+   293     3x              return null;
    294                 }
    295
+   296  1807x          if (! array_key_exists($domain, self::$translations[$locale])) {
    297                     return null;
    298                 }
    299
+   300  1807x          if (! array_key_exists($key, self::$translations[$locale][$domain])) {
+   301     1x              return null;
    302                 }
    303
    304                 /** @var mixed $translation */
+   305  1807x          $translation = self::$translations[$locale][$domain][$key];
    306
+   307  1807x          return is_string($translation) ? $translation : null;
    308             }
    309
    310             /**
    311              * Substitute parameters in a translation string.
    312              *
    313              * @param  string               $translation The translation string
    314              * @param  array<string, mixed> $parameters  The parameters to substitute
    315              * @return string               The translation with substituted parameters
    316              *
    317              * @psalm-suppress PossiblyUndefinedIntArrayOffset
    318              */
    319             private static function substituteParameters(string $translation, array $parameters): string
    320             {
+   321  1805x          if ([] === $parameters) {
+   322   742x              return $translation;
    323                 }
    324
+   325  1072x          $result = preg_replace_callback('/%%?([^%]+)%%?/', static function ($matches) use ($parameters) {
+   326   840x              $paramName = $matches[1];
    327
    328                     // Try with % wrapper first
+   329   840x              $wrappedKey = sprintf('%%%s%%', $paramName);
    330
+   331   840x              if (array_key_exists($wrappedKey, $parameters)) {
    332                         /** @var mixed $value */
+   333   827x                  $value = $parameters[$wrappedKey];
    334
+   335   827x                  return is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
+   336   827x                      ? (string) $value
+   337   827x                      : $matches[0];
    338                     }
    339
    340                     // Try without % wrapper
+   341    15x              if (array_key_exists($paramName, $parameters)) {
    342                         /** @var mixed $value */
    343                         $value = $parameters[$paramName];
    344
    345                         return is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
    346                             ? (string) $value
    347                             : $matches[0];
    348                     }
    349
    350                     // Return original if parameter not found
+   351    15x              return $matches[0];
+   352  1072x          }, $translation);
    353
+   354  1072x          return $result ?? $translation;
    355             }
    356
    357             /**
    358              * Translate a message key with optional parameters.
    359              *
    360              * @param  string               $key        The translation key (dot notation)
    361              * @param  array<string, mixed> $parameters Parameters for substitution
    362              * @param  string               $domain     The translation domain
    363              * @param  string|null          $locale     The locale to use (null for default)
    364              * @return string               The translated message or the key if translation not found
    365              */
    366             private static function translate(string $key, array $parameters = [], string $domain = 'messages', ?string $locale = null): string
    367             {
+   368  1805x          self::ensureInitialized();
    369
+   370  1805x          $locale ??= self::$defaultLocale;
    371
    372                 // Try to get translation for requested locale
+   373  1805x          $translation = self::getTranslation($key, $locale, $domain);
    374
    375                 // Fallback to default locale if not found and different from requested
+   376  1805x          if (null === $translation && $locale !== self::$defaultLocale) {
+   377     1x              $translation = self::getTranslation($key, self::$defaultLocale, $domain);
    378                 }
    379
    380                 // If still not found, return the key
+   381  1805x          if (null === $translation) {
+   382     2x              return $key;
    383                 }
    384
    385                 // Substitute parameters
+   386  1805x          return self::substituteParameters($translation, $parameters);
    387             }
    388         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
