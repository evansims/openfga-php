[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `AuthenticationError.php`

# `src/Exceptions/AuthenticationError.php`

**100.0%** of lines covered: 17 of 17.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Exceptions/AuthenticationError.php) at `693d5ea`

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
      7         use InvalidArgumentException;
      8         use OpenFGA\{Language, Messages, Translation\Translator};
      9         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     10         use ReflectionException;
     11         use Throwable;
     12
     13         /**
     14          * Authentication error types for the OpenFGA SDK.
     15          *
     16          * Defines specific authentication failure scenarios that can occur
     17          * when interacting with the OpenFGA API, such as expired or invalid
     18          * tokens. Each case provides a factory method to create the corresponding
     19          * AuthenticationException with appropriate context.
     20          *
     21          * Authentication errors typically occur during the OAuth 2.0 flow or when
     22          * using access tokens with OpenFGA API requests. These errors indicate that
     23          * the provided credentials are no longer valid or were never valid, requiring
     24          * token refresh or re-authentication.
     25          *
     26          * @see https://openfga.dev/docs/getting-started/setup-openfga OpenFGA Setup Guide
     27          * @see AuthenticationException Concrete exception implementation
     28          */
     29         enum AuthenticationError: string
     30         {
     31             use ExceptionLocationTrait;
     32
     33             /**
     34              * Access token has expired and needs to be refreshed.
     35              *
     36              * Occurs when an access token's expiration time has passed,
     37              * requiring a new token to be obtained through the OAuth flow.
     38              */
     39             case TokenExpired = 'token_expired';
     40
     41             /**
     42              * Access token is invalid or malformed.
     43              *
     44              * Occurs when the provided token is not recognized by the
     45              * authorization server or has an invalid format.
     46              */
     47             case TokenInvalid = 'token_invalid';
     48
     49             /**
     50              * An access token could not be obtained from the authorization server.
     51              *
     52              * Occurs when the token request cannot be sent, the transport fails,
     53              * or the issuer answers with a status outside the 2xx range.
     54              */
     55             case TokenRequestFailed = 'token_request_failed';
     56
     57             /**
     58              * Create a new AuthenticationException for this error type.
     59              *
     60              * Factory method that creates an AuthenticationException instance with the
     61              * current error type and provided context information. This provides a
     62              * convenient way to generate typed exceptions with proper error categorization
     63              * and rich debugging context for OpenFGA authentication failures.
     64              *
     65              * The exception will automatically capture the correct file and line location
     66              * where this method was called (typically where `throw` occurs), ensuring
     67              * debuggers show the actual throw location rather than this factory method.
     68              *
     69              * @param RequestInterface|null  $request  The PSR-7 HTTP request that triggered the authentication failure, if applicable
     70              * @param ResponseInterface|null $response The PSR-7 HTTP response containing authentication error details, if applicable
     71              * @param array<string, mixed>   $context  Additional context data including token information, error details, and debugging information
     72              * @param Throwable|null         $prev     The previous throwable used for exception chaining, if any
     73              *
     74              * @throws InvalidArgumentException If message translation parameters are invalid
     75              * @throws ReflectionException      If location capture fails
     76              *
     77              * @return AuthenticationException The newly created AuthenticationException instance with comprehensive error context
     78              */
     79             public function exception(
     80                 ?RequestInterface $request = null,
     81                 ?ResponseInterface $response = null,
     82                 array $context = [],
     83                 ?Throwable $prev = null,
     84             ): AuthenticationException {
+    85   117x          $exception = new AuthenticationException($this, $request, $response, $context, $prev);
+    86   117x          self::captureThrowLocation($exception);
     87
+    88   117x          return $exception;
     89             }
     90
     91             /**
     92              * Get a user-friendly error message for this authentication error.
     93              *
     94              * Provides appropriate messaging for different authentication failures
     95              * that can be displayed to end users or used in error logs.
     96              * Messages are localized using the translation system.
     97              *
     98              * @param  string|null $locale Optional locale override for message translation
     99              * @return string      A descriptive, localized error message
    100              */
    101             public function getUserMessage(?string $locale = null): string
    102             {
+   103     7x          $language = null !== $locale ? Language::fromLocale($locale) : null;
    104
+   105     7x          return match ($this) {
+   106     7x              self::TokenExpired => Translator::trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], $language),
+   107     4x              self::TokenInvalid => Translator::trans(Messages::AUTH_USER_MESSAGE_TOKEN_INVALID, [], $language),
+   108     7x              self::TokenRequestFailed => Translator::trans(
+   109     7x                  Messages::AUTH_USER_MESSAGE_TOKEN_REQUEST_FAILED,
+   110     7x                  [],
+   111     7x                  $language,
+   112     7x              ),
+   113     7x          };
    114             }
    115
    116             /**
    117              * Check if this authentication error indicates the token should be refreshed.
    118              *
    119              * Useful for implementing automatic token refresh logic in OAuth flows.
    120              *
    121              * @return bool True if token refresh should be attempted, false otherwise
    122              */
    123             public function isTokenRefreshable(): bool
    124             {
+   125     6x          return match ($this) {
+   126     6x              self::TokenExpired => true,
+   127     6x              self::TokenInvalid, self::TokenRequestFailed => false,
+   128     6x          };
    129             }
    130         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
