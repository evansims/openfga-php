[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `ConfigurationError.php`

# `src/Exceptions/ConfigurationError.php`

**100.0%** of lines covered: 21 of 21.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Exceptions/ConfigurationError.php) at `c30c84f`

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
      8         use Psr\Http\Message\{RequestInterface, ResponseInterface};
      9         use ReflectionException;
     10         use Throwable;
     11
     12         /**
     13          * Configuration error types for the OpenFGA SDK.
     14          *
     15          * Defines specific configuration-related failures that can occur when
     16          * setting up or using the SDK, typically related to missing required
     17          * PSR HTTP components or invalid configuration parameters.
     18          * Each case provides a factory method to create the corresponding ConfigurationException.
     19          *
     20          * Configuration errors usually occur during SDK initialization when required
     21          * dependencies are missing or improperly configured. These errors indicate
     22          * that the SDK cannot operate properly due to missing PSR-7/PSR-17/PSR-18
     23          * components or invalid configuration settings.
     24          *
     25          * @see https://openfga.dev/docs/getting-started/setup-openfga OpenFGA Setup Guide
     26          * @see ConfigurationException Concrete exception implementation
     27          */
     28         enum ConfigurationError: string
     29         {
     30             use ExceptionLocationTrait;
     31
     32             case HttpClientMissing = 'http_client_missing';
     33
     34             case HttpRequestFactoryMissing = 'http_request_factory_missing';
     35
     36             case HttpResponseFactoryMissing = 'http_response_factory_missing';
     37
     38             case HttpStreamFactoryMissing = 'http_stream_factory_missing';
     39
     40             case InvalidLanguage = 'invalid_language';
     41
     42             case InvalidRetryCount = 'invalid_retry_count';
     43
     44             case InvalidUrl = 'invalid_url';
     45
     46             /**
     47              * Create a new ConfigurationException for this error type.
     48              *
     49              * Factory method that creates a ConfigurationException instance with the
     50              * current error type and provided context information. This provides a
     51              * convenient way to generate typed exceptions with proper error categorization
     52              * and rich debugging context for OpenFGA configuration failures.
     53              *
     54              * The exception will automatically capture the correct file and line location
     55              * where this method was called (typically where `throw` occurs), ensuring
     56              * debuggers show the actual throw location rather than this factory method.
     57              *
     58              * @param RequestInterface|null  $request  The PSR-7 HTTP request being processed when configuration error occurred, if applicable
     59              * @param ResponseInterface|null $response The PSR-7 HTTP response received, if applicable
     60              * @param array<string, mixed>   $context  Additional context data including configuration details, missing components, and debugging information
     61              * @param Throwable|null         $prev     The previous throwable used for exception chaining, if any
     62              *
     63              * @throws InvalidArgumentException If message translation parameters are invalid
     64              * @throws ReflectionException      If location capture fails
     65              *
     66              * @return ConfigurationException The newly created ConfigurationException instance with comprehensive error context
     67              */
     68             public function exception(
     69                 ?RequestInterface $request = null,
     70                 ?ResponseInterface $response = null,
     71                 array $context = [],
     72                 ?Throwable $prev = null,
     73             ): ConfigurationException {
+    74    82x          $exception = new ConfigurationException($this, $request, $response, $context, $prev);
+    75    82x          self::captureThrowLocation($exception);
     76
+    77    82x          return $exception;
     78             }
     79
     80             /**
     81              * Get the recommended PSR interface for this configuration error.
     82              *
     83              * Provides the specific PSR interface name that should be implemented
     84              * to resolve this configuration error, useful for error messages and documentation.
     85              *
     86              * @return string The PSR interface name
     87              */
     88             public function getRequiredPsrInterface(): string
     89             {
+    90     4x          return match ($this) {
+    91     4x              self::HttpClientMissing => 'Psr\\Http\\Client\\ClientInterface',
+    92     3x              self::HttpRequestFactoryMissing => 'Psr\\Http\\Message\\RequestFactoryInterface',
+    93     2x              self::HttpResponseFactoryMissing => 'Psr\\Http\\Message\\ResponseFactoryInterface',
+    94     1x              self::HttpStreamFactoryMissing => 'Psr\\Http\\Message\\StreamFactoryInterface',
+    95     4x              self::InvalidUrl,
+    96     4x              self::InvalidLanguage,
+    97     4x              self::InvalidRetryCount => '',
+    98     4x          };
     99             }
    100
    101             /**
    102              * Check if this configuration error is related to missing PSR HTTP components.
    103              *
    104              * Useful for providing specific error handling and setup guidance
    105              * when PSR HTTP dependencies are not properly configured.
    106              *
    107              * @return bool True if the error is related to missing HTTP components, false otherwise
    108              */
    109             public function isHttpComponentMissing(): bool
    110             {
+   111     2x          return match ($this) {
+   112     2x              self::HttpClientMissing,
+   113     2x              self::HttpRequestFactoryMissing,
+   114     2x              self::HttpResponseFactoryMissing,
+   115     2x              self::HttpStreamFactoryMissing => true,
+   116     2x              self::InvalidUrl,
+   117     2x              self::InvalidLanguage,
+   118     2x              self::InvalidRetryCount => false,
+   119     2x          };
    120             }
    121         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
