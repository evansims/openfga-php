[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Translation](README.md) / `Translator.php`

# `src/Translation/Translator.php`

**100.0%** of lines covered: 82 of 82.

[View on GitHub](https://github.com/evansims/openfga-php/blob/8352251b8c127e6a5a3ce16f39105a971ec8e7e1/src/Translation/Translator.php) at `8352251`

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
+   100   689x          return self::$defaultLocale;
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
+   121  5971x          self::$translations = [];
+   122  5971x          self::$initialized = false;
+   123  5971x          self::$defaultLocale = Language::default()->locale();
    124             }
    125
    126             /**
    127              * @inheritDoc
    128              */
    129             #[Override]
    130             public static function setDefaultLanguage(Language $language): void
    131             {
+   132  5971x          self::$defaultLocale = $language->locale();
    133             }
    134
    135             /**
    136              * @inheritDoc
    137              */
    138             #[Override]
    139             public static function setDefaultLocale(string $locale): void
    140             {
+   141   697x          self::$defaultLocale = $locale;
    142             }
    143
    144             /**
    145              * @inheritDoc
    146              */
    147             #[Override]
    148             public static function trans(Messages $message, array $parameters = [], ?Language $language = null): string
    149             {
+   150  1894x          $locale = $language instanceof Language ? $language->locale() : null;
    151
+   152  1894x          $formattedParameters = array_combine(
+   153  1894x              array_map(
+   154  1894x                  static fn (string $key): string => str_starts_with($key, '%') && str_ends_with($key, '%')
+   155     5x                      ? $key
+   156  1145x                      : sprintf('%%%s%%', $key),
+   157  1894x                  array_keys($parameters),
+   158  1894x              ),
+   159  1894x              $parameters,
+   160  1894x          );
    161
+   162  1894x          return self::translate($message->key(), $formattedParameters, 'messages', $locale);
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
+   186  1900x          self::$translations[$locale][$domain] = array_replace(
+   187  1900x              self::$translations[$locale][$domain] ?? [],
+   188  1900x              $translations,
+   189  1900x          );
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
+   205  1900x          if (array_key_exists($translationFile, self::$bundled)) {
+   206  1900x              return self::$bundled[$translationFile];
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
+   226  1900x          if (self::$initialized) {
+   227   869x              return;
    228                 }
    229
+   230  1900x          self::$initialized = true;
    231
+   232  1900x          $translationFiles = glob(dirname(__DIR__, 2) . '/translations/messages.*.yaml');
    233
+   234  1900x          if (! is_array($translationFiles)) {
    235                     return;
    236                 }
    237
+   238  1900x          foreach ($translationFiles as $translationFile) {
+   239  1900x              if (1 === preg_match('/^messages\.([a-z]{2}(?:[_-][A-Z]{2})?)\.yaml$/D', basename($translationFile), $matches)) {
+   240  1900x                  $translations = self::bundledTranslations($translationFile);
    241
+   242  1900x                  if (null !== $translations) {
+   243  1900x                      self::addTranslations($translations, $matches[1]);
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
    257              */
    258             private static function flattenArray(array $array, string $prefix = ''): array
    259             {
    260                 /** @var array<string, mixed> $result */
+   261    13x          $result = [];
    262
+   263    13x          foreach ($array as $key => $value) {
+   264    13x              if (! is_string($key)) {
    265                         continue;
    266                     }
    267
+   268    13x              $newKey = '' === $prefix ? $key : sprintf('%s.%s', $prefix, $key);
    269
+   270    13x              if (is_array($value)) {
    271                         /** @var array<string, mixed> $value */
+   272    13x                  $result = array_merge($result, self::flattenArray($value, $newKey));
    273                     } else {
+   274    13x                  $result[$newKey] = $value;
    275                     }
    276                 }
    277
+   278    13x          return $result;
    279             }
    280
    281             /**
    282              * Get a translation for a specific key, locale, and domain.
    283              *
    284              * @param  string      $key    The translation key
    285              * @param  string      $locale The locale
    286              * @param  string      $domain The domain
    287              * @return string|null The translation or null if not found
    288              */
    289             private static function getTranslation(string $key, string $locale, string $domain): ?string
    290             {
+   291  1900x          if (! array_key_exists($locale, self::$translations)) {
+   292     3x              return null;
    293                 }
    294
+   295  1899x          if (! array_key_exists($domain, self::$translations[$locale])) {
    296                     return null;
    297                 }
    298
+   299  1899x          if (! array_key_exists($key, self::$translations[$locale][$domain])) {
+   300     1x              return null;
    301                 }
    302
    303                 /** @var mixed $translation */
+   304  1899x          $translation = self::$translations[$locale][$domain][$key];
    305
+   306  1899x          return is_string($translation) ? $translation : null;
    307             }
    308
    309             /**
    310              * Substitute parameters in a translation string.
    311              *
    312              * @param  string               $translation The translation string
    313              * @param  array<string, mixed> $parameters  The parameters to substitute
    314              * @return string               The translation with substituted parameters
    315              *
    316              * @psalm-suppress PossiblyUndefinedIntArrayOffset
    317              */
    318             private static function substituteParameters(string $translation, array $parameters): string
    319             {
+   320  1897x          if ([] === $parameters) {
+   321   760x              return $translation;
    322                 }
    323
+   324  1146x          $result = preg_replace_callback('/%%?([^%]+)%%?/', static function ($matches) use ($parameters) {
+   325   907x              $paramName = $matches[1];
    326
    327                     // Try with % wrapper first
+   328   907x              $wrappedKey = sprintf('%%%s%%', $paramName);
    329
+   330   907x              if (array_key_exists($wrappedKey, $parameters)) {
    331                         /** @var mixed $value */
+   332   894x                  $value = $parameters[$wrappedKey];
    333
+   334   894x                  return is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
+   335   894x                      ? (string) $value
+   336   894x                      : $matches[0];
    337                     }
    338
    339                     // Try without % wrapper
+   340    15x              if (array_key_exists($paramName, $parameters)) {
    341                         /** @var mixed $value */
    342                         $value = $parameters[$paramName];
    343
    344                         return is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))
    345                             ? (string) $value
    346                             : $matches[0];
    347                     }
    348
    349                     // Return original if parameter not found
+   350    15x              return $matches[0];
+   351  1146x          }, $translation);
    352
+   353  1146x          return $result ?? $translation;
    354             }
    355
    356             /**
    357              * Translate a message key with optional parameters.
    358              *
    359              * @param  string               $key        The translation key (dot notation)
    360              * @param  array<string, mixed> $parameters Parameters for substitution
    361              * @param  string               $domain     The translation domain
    362              * @param  string|null          $locale     The locale to use (null for default)
    363              * @return string               The translated message or the key if translation not found
    364              */
    365             private static function translate(string $key, array $parameters = [], string $domain = 'messages', ?string $locale = null): string
    366             {
+   367  1897x          self::ensureInitialized();
    368
+   369  1897x          $locale ??= self::$defaultLocale;
    370
    371                 // Try to get translation for requested locale
+   372  1897x          $translation = self::getTranslation($key, $locale, $domain);
    373
    374                 // Fallback to default locale if not found and different from requested
+   375  1897x          if (null === $translation && $locale !== self::$defaultLocale) {
+   376     1x              $translation = self::getTranslation($key, self::$defaultLocale, $domain);
    377                 }
    378
    379                 // If still not found, return the key
+   380  1897x          if (null === $translation) {
+   381     2x              return $key;
    382                 }
    383
    384                 // Substitute parameters
+   385  1897x          return self::substituteParameters($translation, $parameters);
    386             }
    387         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
