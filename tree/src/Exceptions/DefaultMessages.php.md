[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `DefaultMessages.php`

# `src/Exceptions/DefaultMessages.php`

**100.0%** of lines covered: 10 of 10.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Exceptions/DefaultMessages.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Exceptions;
      6
      7         use OpenFGA\Messages;
      8         use OpenFGA\Translation\Translator;
      9         use Override;
     10
     11         /**
     12          * Maps exception error enums to their default message keys.
     13          *
     14          * This class provides the concrete implementation for mapping various error
     15          * enum types to their corresponding translation message keys. It maintains
     16          * comprehensive mappings for all error categories in the OpenFGA SDK,
     17          * enabling consistent and translatable error messages.
     18          *
     19          * The class uses static arrays to maintain mappings between error enum values
     20          * and message keys, providing fast lookup performance while keeping the
     21          * mappings centralized and maintainable. Each error category has its own
     22          * mapping array and corresponding method for type-safe access.
     23          *
     24          * Error categories supported:
     25          * - Authentication errors: Token expiration, invalid credentials
     26          * - Client errors: General validation and usage failures
     27          * - Configuration errors: Missing PSR components, setup issues
     28          * - Network errors: HTTP failures, timeouts, connectivity issues
     29          * - Serialization errors: JSON parsing, schema validation failures
     30          *
     31          * @see Messages Message key enumeration
     32          * @see Translator Translation system
     33          */
     34         final class DefaultMessages implements DefaultMessagesInterface
     35         {
     36             /**
     37              * @var array<string, Messages>
     38              */
     39             private const AUTHENTICATION_ERROR_MESSAGES = [
     40                 AuthenticationError::TokenExpired->value => Messages::AUTH_ERROR_TOKEN_EXPIRED,
     41                 AuthenticationError::TokenInvalid->value => Messages::AUTH_ERROR_TOKEN_INVALID,
     42                 AuthenticationError::TokenRequestFailed->value => Messages::AUTH_ERROR_TOKEN_REQUEST_FAILED,
     43             ];
     44
     45             /**
     46              * @var array<string, Messages>
     47              */
     48             private const CLIENT_ERROR_MESSAGES = [
     49                 ClientError::Authentication->value => Messages::CLIENT_ERROR_AUTHENTICATION,
     50                 ClientError::Configuration->value => Messages::CLIENT_ERROR_CONFIGURATION,
     51                 ClientError::Network->value => Messages::CLIENT_ERROR_NETWORK,
     52                 ClientError::Serialization->value => Messages::CLIENT_ERROR_SERIALIZATION,
     53                 ClientError::Validation->value => Messages::CLIENT_ERROR_VALIDATION,
     54             ];
     55
     56             /**
     57              * @var array<string, Messages>
     58              */
     59             private const CONFIGURATION_ERROR_MESSAGES = [
     60                 ConfigurationError::HttpClientMissing->value => Messages::CONFIG_ERROR_HTTP_CLIENT_MISSING,
     61                 ConfigurationError::HttpRequestFactoryMissing->value => Messages::CONFIG_ERROR_HTTP_REQUEST_FACTORY_MISSING,
     62                 ConfigurationError::HttpResponseFactoryMissing->value => Messages::CONFIG_ERROR_HTTP_RESPONSE_FACTORY_MISSING,
     63                 ConfigurationError::HttpStreamFactoryMissing->value => Messages::CONFIG_ERROR_HTTP_STREAM_FACTORY_MISSING,
     64                 ConfigurationError::InvalidUrl->value => Messages::CONFIG_ERROR_INVALID_URL,
     65                 ConfigurationError::InvalidLanguage->value => Messages::CONFIG_ERROR_INVALID_LANGUAGE,
     66                 ConfigurationError::InvalidRetryCount->value => Messages::CONFIG_ERROR_INVALID_RETRY_COUNT,
     67             ];
     68
     69             /**
     70              * @var array<string, Messages>
     71              */
     72             private const NETWORK_ERROR_MESSAGES = [
     73                 NetworkError::Conflict->value => Messages::NETWORK_ERROR_CONFLICT,
     74                 NetworkError::Forbidden->value => Messages::NETWORK_ERROR_FORBIDDEN,
     75                 NetworkError::Invalid->value => Messages::NETWORK_ERROR_INVALID,
     76                 NetworkError::Request->value => Messages::NETWORK_ERROR_REQUEST,
     77                 NetworkError::Server->value => Messages::NETWORK_ERROR_SERVER,
     78                 NetworkError::Timeout->value => Messages::NETWORK_ERROR_TIMEOUT,
     79                 NetworkError::Unauthenticated->value => Messages::NETWORK_ERROR_UNAUTHENTICATED,
     80                 NetworkError::UndefinedEndpoint->value => Messages::NETWORK_ERROR_UNDEFINED_ENDPOINT,
     81                 NetworkError::Unexpected->value => Messages::NETWORK_ERROR_UNEXPECTED,
     82             ];
     83
     84             /**
     85              * @var array<string, Messages>
     86              */
     87             private const SERIALIZATION_ERROR_MESSAGES = [
     88                 SerializationError::CouldNotAddItemsToCollection->value => Messages::SERIALIZATION_ERROR_COULD_NOT_ADD_ITEMS,
     89                 SerializationError::EmptyCollection->value => Messages::SERIALIZATION_ERROR_EMPTY_COLLECTION,
     90                 SerializationError::InvalidItemType->value => Messages::SERIALIZATION_ERROR_INVALID_ITEM_TYPE,
     91                 SerializationError::MissingRequiredConstructorParameter->value => Messages::SERIALIZATION_ERROR_MISSING_REQUIRED_PARAM,
     92                 SerializationError::Response->value => Messages::SERIALIZATION_ERROR_RESPONSE,
     93                 SerializationError::UndefinedItemType->value => Messages::SERIALIZATION_ERROR_UNDEFINED_ITEM_TYPE,
     94             ];
     95
     96             /**
     97              * @inheritDoc
     98              */
     99             #[Override]
    100             public static function forAuthenticationError(AuthenticationError $error): Messages
    101             {
+   102    95x          return self::AUTHENTICATION_ERROR_MESSAGES[$error->value];
    103             }
    104
    105             /**
    106              * @inheritDoc
    107              */
    108             #[Override]
    109             public static function forClientError(ClientError $error): Messages
    110             {
+   111   256x          return self::CLIENT_ERROR_MESSAGES[$error->value];
    112             }
    113
    114             /**
    115              * @inheritDoc
    116              */
    117             #[Override]
    118             public static function forConfigurationError(ConfigurationError $error): Messages
    119             {
+   120    75x          return self::CONFIGURATION_ERROR_MESSAGES[$error->value];
    121             }
    122
    123             /**
    124              * @inheritDoc
    125              */
    126             #[Override]
    127             public static function forError(ClientError | AuthenticationError | ConfigurationError | NetworkError | SerializationError $error): Messages
    128             {
    129                 return match (true) {
+   130     1x              $error instanceof ClientError => self::forClientError($error),
+   131     1x              $error instanceof AuthenticationError => self::forAuthenticationError($error),
+   132     1x              $error instanceof ConfigurationError => self::forConfigurationError($error),
+   133     1x              $error instanceof NetworkError => self::forNetworkError($error),
+   134     1x              $error instanceof SerializationError => self::forSerializationError($error),
    135                 };
    136             }
    137
    138             /**
    139              * @inheritDoc
    140              */
    141             #[Override]
    142             public static function forNetworkError(NetworkError $error): Messages
    143             {
+   144   361x          return self::NETWORK_ERROR_MESSAGES[$error->value];
    145             }
    146
    147             /**
    148              * @inheritDoc
    149              */
    150             #[Override]
    151             public static function forSerializationError(SerializationError $error): Messages
    152             {
+   153   124x          return self::SERIALIZATION_ERROR_MESSAGES[$error->value];
    154             }
    155         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
