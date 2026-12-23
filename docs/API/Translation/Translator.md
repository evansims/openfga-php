# Translator

Translation service for OpenFGA SDK messages.

This implementation provides centralized message translation with parameter substitution without external dependencies. It supports multiple locales, domain-based organization, and automatic fallback to default locale when translations are missing.

The service uses a singleton pattern to maintain translation state across the application lifecycle and supports parameter substitution using %parameter% placeholder format for compatibility with existing message definitions.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`addResource()`](#addresource)
  - [`getDefaultLanguage()`](#getdefaultlanguage)
  - [`getDefaultLocale()`](#getdefaultlocale)
  - [`has()`](#has)
  - [`reset()`](#reset)
  - [`setDefaultLanguage()`](#setdefaultlanguage)
  - [`setDefaultLocale()`](#setdefaultlocale)
  - [`trans()`](#trans)
  - [`transKey()`](#transkey)

</details>

## Namespace

`OpenFGA\Translation`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php)

## Implements

- [`TranslatorInterface`](TranslatorInterface.md)

## Related Classes

- [TranslatorInterface](../Translation/TranslatorInterface.md) (interface)

## Methods

### addResource

```php
public static function addResource(
    string $format,
    string $resource,
    string $locale,
    string $domain = 'messages',
): void
```

Add a translation resource to the translator.

Merges a translation file into the messages already loaded for its locale and domain, so you can reword a few messages without copying the whole file. A key in the file replaces the same key already loaded, every other message is kept, and the file added last wins. The SDK's bundled translations load first, even when you call this before the first translation, so your messages always take precedence over the bundled ones.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L71)

#### Parameters

| Name        | Type     | Description                                          |
| ----------- | -------- | ---------------------------------------------------- |
| `$format`   | `string` | The file format (for example, 'yaml', 'json', 'php') |
| `$resource` | `string` | The path to the translation file                     |
| `$locale`   | `string` | The locale code (for example, 'en', 'es', 'fr')      |
| `$domain`   | `string` | The translation domain (defaults to 'messages')      |

#### Returns

`void`

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If format is unsupported or translation file is not found
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getDefaultLanguage

```php
public static function getDefaultLanguage(): OpenFGA\Language
```

Get the current default language.

Returns the Language enum representing the current default locale.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L89)

#### Returns

[`Language`](../Language.md) — The current default language

### getDefaultLocale

```php
public static function getDefaultLocale(): string
```

Get the current default locale.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L98)

#### Returns

`string` — The current default locale code

### has

```php
public static function has(OpenFGA\Messages $message, ?string $locale = null): bool
```

Check if a translation exists for the given message.

Determines whether a specific message has been translated in the given locale. This is useful for conditional messaging or fallback handling when translations may not be available for all locales. The translator skips a translation file that cannot be loaded, so this returns false for that file's locale instead of throwing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L107)

#### Parameters

| Name       | Type                         | Description                                     |
| ---------- | ---------------------------- | ----------------------------------------------- |
| `$message` | [`Messages`](../Messages.md) | The message enum case to check                  |
| `$locale`  | `string` &#124; `null`       | Locale to check (defaults to configured locale) |

#### Returns

`bool` — True if translation exists, false otherwise

### reset

```php
public static function reset(): void
```

Reset the translator instance.

Drops every translation you added, restores English as the default language, and reloads the SDK's bundled translations on next use. This is particularly useful for testing scenarios where you need to start with a clean slate or when dynamically switching translation configurations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L119)

#### Returns

`void`

### setDefaultLanguage

```php
public static function setDefaultLanguage(OpenFGA\Language $language): void
```

Set the default language for translations.

Configures the default language that is used for all translation operations when no specific language is provided. This method provides type-safe language configuration using the Language enum.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L130)

#### Parameters

| Name        | Type                         | Description                    |
| ----------- | ---------------------------- | ------------------------------ |
| `$language` | [`Language`](../Language.md) | The language to set as default |

#### Returns

`void`

### setDefaultLocale

```php
public static function setDefaultLocale(string $locale): void
```

Set the default locale for translations.

Configures the default locale that is used for all translation operations when no specific locale is provided. This setting affects the behavior of all translation methods and determines fallback behavior.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L139)

#### Parameters

| Name      | Type     | Description                                     |
| --------- | -------- | ----------------------------------------------- |
| `$locale` | `string` | The locale code (for example, 'en', 'es', 'fr') |

#### Returns

`void`

### trans

```php
public static function trans(
    OpenFGA\Messages $message,
    array $parameters = [],
    ?OpenFGA\Language $language = null,
): string
```

Translate a message using a Messages enum case with Language enum.

Provides type-safe message translation using both the Messages and Language enums for maximum compile-time safety and better developer experience. This is the preferred method for translating SDK messages. If a translation file cannot be loaded, this skips it and falls back to the default language, then to the message key.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L148)

#### Parameters

| Name          | Type                                       | Description                                               |
| ------------- | ------------------------------------------ | --------------------------------------------------------- |
| `$message`    | [`Messages`](../Messages.md)               | The message enum case to translate                        |
| `$parameters` | `array`&lt;`string`, `mixed`&gt;           | Parameters to substitute in the message (key-value pairs) |
| `$language`   | [`Language`](../Language.md) &#124; `null` | Language to use (defaults to configured language)         |

#### Returns

`string` — The translated and parameterized message

### transKey

```php
public static function transKey(string $key, array $parameters = [], ?string $locale = null): string
```

Translate a message using a translation key string.

Provides direct translation access using string keys instead of the Messages enum. This method is useful for dynamic translations or when integrating with external translation keys that are not defined in the Messages enum.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Translation/Translator.php#L169)

#### Parameters

| Name          | Type                             | Description                                               |
| ------------- | -------------------------------- | --------------------------------------------------------- |
| `$key`        | `string`                         | The translation key to look up                            |
| `$parameters` | `array`&lt;`string`, `mixed`&gt; | Parameters to substitute in the message (key-value pairs) |
| `$locale`     | `string` &#124; `null`           | Locale to use (defaults to configured locale)             |

#### Returns

`string` — The translated and parameterized message, or the key itself if no translation found
