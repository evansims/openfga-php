[evansims/openfga-php](../../README.md) / [src](README.md) / `Language.php`

# `src/Language.php`

**100.0%** of lines covered: 56 of 56.

[View on GitHub](https://github.com/evansims/openfga-php/blob/a1facae8b7c2b4e4a88c76ad9fb6703f5464a8f7/src/Language.php) at `a1facae`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA;
      6
      7         use InvalidArgumentException;
      8         use OpenFGA\Translation\Translator;
      9
     10         /**
     11          * Supported languages for OpenFGA SDK internationalization.
     12          *
     13          * This enum represents all available languages for SDK messages and error
     14          * translations, providing type-safe language selection with rich metadata
     15          * about each supported locale including native names, ISO codes, and
     16          * text directionality.
     17          *
     18          * @see Translator For the translation system implementation
     19          * @see https://openfga.dev/docs/getting-started/setup-sdk-client#language SDK language configuration
     20          */
     21         enum Language: string
     22         {
     23             /**
     24              * Chinese Simplified language support.
     25              */
     26             case ChineseSimplified = 'zh_CN';
     27
     28             /**
     29              * Dutch language support.
     30              */
     31             case Dutch = 'nl';
     32
     33             /**
     34              * English language support (default).
     35              */
     36             case English = 'en';
     37
     38             /**
     39              * French language support.
     40              */
     41             case French = 'fr';
     42
     43             /**
     44              * German language support.
     45              */
     46             case German = 'de';
     47
     48             /**
     49              * Italian language support.
     50              */
     51             case Italian = 'it';
     52
     53             /**
     54              * Japanese language support.
     55              */
     56             case Japanese = 'ja';
     57
     58             /**
     59              * Korean language support.
     60              */
     61             case Korean = 'ko';
     62
     63             /**
     64              * Brazilian Portuguese language support.
     65              */
     66             case PortugueseBrazilian = 'pt_BR';
     67
     68             /**
     69              * Russian language support.
     70              */
     71             case Russian = 'ru';
     72
     73             /**
     74              * Spanish language support.
     75              */
     76             case Spanish = 'es';
     77
     78             /**
     79              * Swedish language support.
     80              */
     81             case Swedish = 'sv';
     82
     83             /**
     84              * Turkish language support.
     85              */
     86             case Turkish = 'tr';
     87
     88             /**
     89              * Ukrainian language support.
     90              */
     91             case Ukrainian = 'uk';
     92
     93             /**
     94              * Get the default language for the SDK.
     95              *
     96              * Returns English as the default language when no specific
     97              * language preference has been configured.
     98              *
     99              * @return self The default language (English)
    100              */
    101             public static function default(): self
    102             {
+   103     8x          return self::English;
    104             }
    105
    106             /**
    107              * Create a Language enum from a locale code string.
    108              *
    109              * Supports both underscore and hyphen separators for locale codes
    110              * (for example, "pt_BR" or "pt-BR" both map to PortugueseBrazilian).
    111              *
    112              * @param  string    $locale The locale code to parse
    113              * @return self|null The matching Language enum or null if not found
    114              */
    115             public static function fromLocale(string $locale): ?self
    116             {
    117                 // Normalize locale separators to underscore
+   118    12x          $normalizedLocale = str_replace('-', '_', $locale);
    119
+   120    12x          foreach (self::cases() as $case) {
+   121    12x              if ($case->value === $normalizedLocale) {
+   122     9x                  return $case;
    123                     }
    124                 }
    125
+   126     5x          return null;
    127             }
    128
    129             /**
    130              * Apply this language as the active translation locale.
    131              *
    132              * Sets this language as the default locale for all subsequent
    133              * translation operations until changed or reset.
    134              *
    135              * @throws InvalidArgumentException If the locale format is invalid
    136              */
    137             public function apply(): void
    138             {
+   139   395x          Translator::setDefaultLocale($this->value);
    140             }
    141
    142             /**
    143              * Get the display name of the language in English.
    144              *
    145              * Returns the English name of the language for UI display
    146              * and documentation purposes.
    147              *
    148              * @return string The English name of the language
    149              */
    150             public function displayName(): string
    151             {
+   152     3x          return match ($this) {
+   153     3x              self::German => 'German',
+   154     2x              self::English => 'English',
+   155     2x              self::Spanish => 'Spanish',
+   156     2x              self::French => 'French',
+   157     2x              self::Italian => 'Italian',
+   158     2x              self::Japanese => 'Japanese',
+   159     2x              self::Korean => 'Korean',
+   160     2x              self::Dutch => 'Dutch',
+   161     2x              self::PortugueseBrazilian => 'Portuguese (Brazilian)',
+   162     1x              self::Russian => 'Russian',
+   163     1x              self::Swedish => 'Swedish',
+   164     1x              self::Turkish => 'Turkish',
+   165     1x              self::Ukrainian => 'Ukrainian',
+   166     3x              self::ChineseSimplified => 'Chinese (Simplified)',
+   167     3x          };
    168             }
    169
    170             /**
    171              * Check if this language is the currently active locale.
    172              *
    173              * Determines whether this language is currently set as the
    174              * default locale for translation operations.
    175              *
    176              * @return bool True if this is the active language
    177              */
    178             public function isActive(): bool
    179             {
+   180     1x          return $this->value === Translator::getDefaultLocale();
    181             }
    182
    183             /**
    184              * Get the ISO 639-1 two-letter language code.
    185              *
    186              * Returns the base language code without region specifier.
    187              * For regional variants, this returns the primary language code.
    188              *
    189              * @return string The ISO 639-1 language code
    190              */
    191             public function isoCode(): string
    192             {
+   193     3x          $locale = $this->value;
+   194     3x          $underscorePos = strpos($locale, '_');
    195
+   196     3x          return false !== $underscorePos
+   197     2x              ? substr($locale, 0, $underscorePos)
+   198     3x              : $locale;
    199             }
    200
    201             /**
    202              * Check if this language uses right-to-left text direction.
    203              *
    204              * Useful for UI implementations that need to adjust layout
    205              * direction based on the selected language.
    206              *
    207              * @return bool True if the language is RTL
    208              */
    209             public function isRightToLeft(): bool
    210             {
    211                 // Currently none of our supported languages are RTL
    212                 // This is here for future extensibility
+   213     2x          return false;
    214             }
    215
    216             /**
    217              * Get the locale code for this language.
    218              *
    219              * Returns the full locale identifier including any region
    220              * specifier (for example, "pt_BR" for Brazilian Portuguese).
    221              *
    222              * @return string The locale code
    223              */
    224             public function locale(): string
    225             {
+   226   123x          return $this->value;
    227             }
    228
    229             /**
    230              * Get the native name of the language.
    231              *
    232              * Returns the language name as written in that language,
    233              * useful for language selection interfaces.
    234              *
    235              * @return string The native language name
    236              */
    237             public function nativeName(): string
    238             {
+   239     3x          return match ($this) {
+   240     3x              self::German => 'Deutsch',
+   241     2x              self::English => 'English',
+   242     2x              self::Spanish => 'Español',
+   243     2x              self::French => 'Français',
+   244     2x              self::Italian => 'Italiano',
+   245     2x              self::Japanese => '日本語',
+   246     2x              self::Korean => '한국어',
+   247     2x              self::Dutch => 'Nederlands',
+   248     2x              self::PortugueseBrazilian => 'Português (Brasil)',
+   249     1x              self::Russian => 'Русский',
+   250     1x              self::Swedish => 'Svenska',
+   251     1x              self::Turkish => 'Türkçe',
+   252     1x              self::Ukrainian => 'Українська',
+   253     3x              self::ChineseSimplified => '简体中文',
+   254     3x          };
    255             }
    256
    257             /**
    258              * Get the region code if this is a regional language variant.
    259              *
    260              * Returns the ISO 3166-1 alpha-2 country code for regional
    261              * language variants, or null for generic language codes.
    262              *
    263              * @return string|null The region code or null
    264              */
    265             public function regionCode(): ?string
    266             {
+   267     3x          $locale = $this->value;
+   268     3x          $underscorePos = strpos($locale, '_');
    269
+   270     3x          return false !== $underscorePos
+   271     2x              ? substr($locale, $underscorePos + 1)
+   272     3x              : null;
    273             }
    274
    275             /**
    276              * Execute a callback with this language as the active locale.
    277              *
    278              * Temporarily sets this language as the active locale, executes
    279              * the provided callback, then restores the previous locale.
    280              * This ensures proper cleanup even if the callback throws.
    281              *
    282              * @template T
    283              *
    284              * @param callable(): T $callback The callback to execute
    285              *
    286              * @throws InvalidArgumentException If the locale format is invalid
    287              *
    288              * @return T The result of the callback
    289              */
    290             public function withLocale(callable $callback): mixed
    291             {
+   292     2x          $previousLocale = Translator::getDefaultLocale();
    293
    294                 try {
+   295     2x              $this->apply();
    296
+   297     2x              return $callback();
    298                 } finally {
+   299     2x              Translator::setDefaultLocale($previousLocale);
    300                 }
    301             }
    302         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
