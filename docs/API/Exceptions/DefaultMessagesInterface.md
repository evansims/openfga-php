# DefaultMessagesInterface

Interface for mapping exception error enums to their default message keys.

Provides a contract for retrieving default translation message keys for various types of exceptions in the OpenFGA SDK. This interface enables consistent error messaging across the SDK by centralizing the mapping between error types and their corresponding human-readable messages, supporting internationalization and localization.

The interface handles all major error categories in the OpenFGA SDK: authentication, client, configuration, network, and serialization errors. Each method returns a Messages enum that can be used with the translation system to generate localized error messages.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`forAuthenticationError()`](#forauthenticationerror)
  - [`forClientError()`](#forclienterror)
  - [`forConfigurationError()`](#forconfigurationerror)
  - [`forError()`](#forerror)
  - [`forNetworkError()`](#fornetworkerror)
  - [`forSerializationError()`](#forserializationerror)

</details>

## Namespace

`OpenFGA\Exceptions`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php)

## Related Classes

- [DefaultMessages](../Exceptions/DefaultMessages.md) (implementation)

## Methods

### forAuthenticationError

```php
public static function forAuthenticationError(AuthenticationError $error): Messages
```

Get the default message key for an authentication error.

Maps authentication-related error types (such as expired tokens or invalid credentials) to their corresponding message keys. These messages typically guide users on how to resolve authentication issues with the OpenFGA service.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php#L40)

#### Parameters

| Name     | Type                                            | Description                                          |
| -------- | ----------------------------------------------- | ---------------------------------------------------- |
| `$error` | [`AuthenticationError`](AuthenticationError.md) | The specific authentication error type that occurred |

#### Returns

[`Messages`](../Messages.md) — The corresponding message enum case for translation

### forClientError

```php
public static function forClientError(ClientError $error): Messages
```

Get the default message key for a general client error.

Maps high-level client error categories to their corresponding message keys. These are broad error classifications that encompass various types of SDK usage and operational failures.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php#L52)

#### Parameters

| Name     | Type                            | Description                                  |
| -------- | ------------------------------- | -------------------------------------------- |
| `$error` | [`ClientError`](ClientError.md) | The specific client error type that occurred |

#### Returns

[`Messages`](../Messages.md) — The corresponding message enum case for translation

### forConfigurationError

```php
public static function forConfigurationError(ConfigurationError $error): Messages
```

Get the default message key for a configuration error.

Maps configuration-related error types (such as missing PSR components or invalid setup) to their corresponding message keys. These messages typically provide guidance on proper SDK configuration and setup.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php#L64)

#### Parameters

| Name     | Type                                          | Description                                         |
| -------- | --------------------------------------------- | --------------------------------------------------- |
| `$error` | [`ConfigurationError`](ConfigurationError.md) | The specific configuration error type that occurred |

#### Returns

[`Messages`](../Messages.md) — The corresponding message enum case for translation

### forError

```php
public static function forError(
    AuthenticationError|ClientError|ConfigurationError|NetworkError|SerializationError $error,
): Messages
```

Get the default message key for any supported error type.

Generic method that accepts any error enum type and routes it to the appropriate specific method. This provides a unified interface for error message lookup when the specific error type is not known at compile time.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php#L77)

#### Parameters

| Name     | Type                                                                                                                                                                                                                                      | Description                          |
| -------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------ |
| `$error` | [`AuthenticationError`](AuthenticationError.md) &#124; [`ClientError`](ClientError.md) &#124; [`ConfigurationError`](ConfigurationError.md) &#124; [`NetworkError`](NetworkError.md) &#124; [`SerializationError`](SerializationError.md) | The error enum of any supported type |

#### Returns

[`Messages`](../Messages.md) — The corresponding message enum case for translation

### forNetworkError

```php
public static function forNetworkError(NetworkError $error): Messages
```

Get the default message key for a network error.

Maps network and HTTP-related error types (such as timeouts, HTTP status codes, or connectivity issues) to their corresponding message keys. These messages often include information about retry strategies and network troubleshooting.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php#L90)

#### Parameters

| Name     | Type                              | Description                                   |
| -------- | --------------------------------- | --------------------------------------------- |
| `$error` | [`NetworkError`](NetworkError.md) | The specific network error type that occurred |

#### Returns

[`Messages`](../Messages.md) — The corresponding message enum case for translation

### forSerializationError

```php
public static function forSerializationError(SerializationError $error): Messages
```

Get the default message key for a serialization error.

Maps data serialization and validation error types (such as JSON parsing failures or schema validation errors) to their corresponding message keys. These messages typically provide details about data format issues and validation failures.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Exceptions/DefaultMessagesInterface.php#L103)

#### Parameters

| Name     | Type                                          | Description                                         |
| -------- | --------------------------------------------- | --------------------------------------------------- |
| `$error` | [`SerializationError`](SerializationError.md) | The specific serialization error type that occurred |

#### Returns

[`Messages`](../Messages.md) — The corresponding message enum case for translation
