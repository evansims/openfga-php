[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `ClientError.php`

# `src/Exceptions/ClientError.php`

**100.0%** of lines covered: 3 of 3.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Exceptions/ClientError.php) at `47f6198`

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
     13          * General client error types for the OpenFGA SDK.
     14          *
     15          * Defines high-level error categories that can occur when using the SDK,
     16          * providing a way to classify different types of failures such as
     17          * authentication, configuration, network, serialization, and validation errors.
     18          * Each case provides a factory method to create the corresponding ClientException.
     19          *
     20          * These error categories help applications implement appropriate error handling
     21          * strategies, retry logic, and user messaging based on the type of failure:
     22          *
     23          * - Authentication: Token-related issues, expired credentials, OAuth failures
     24          * - Configuration: Missing PSR components, invalid SDK setup, configuration errors
     25          * - Network: HTTP communication failures, timeouts, API connectivity issues
     26          * - Serialization: JSON parsing errors, schema validation failures, data format issues
     27          * - Validation: Parameter validation failures, invalid API usage, constraint violations
     28          *
     29          * @see https://openfga.dev/docs/getting-started/setup-openfga OpenFGA Setup Guide
     30          * @see ClientException Concrete exception implementation
     31          */
     32         enum ClientError: string
     33         {
     34             use ExceptionLocationTrait;
     35
     36             /**
     37              * Authentication-related failures when communicating with OpenFGA.
     38              *
     39              * Includes token expiration, invalid credentials, OAuth flow failures,
     40              * or other authentication mechanism issues.
     41              */
     42             case Authentication = 'authentication';
     43
     44             /**
     45              * SDK configuration issues that prevent proper operation.
     46              *
     47              * Includes missing PSR HTTP components, invalid configuration parameters,
     48              * or improper SDK setup that prevents API communication.
     49              */
     50             case Configuration = 'configuration';
     51
     52             /**
     53              * Network and HTTP communication failures with the OpenFGA API.
     54              *
     55              * Includes connectivity issues, timeouts, HTTP errors, or other
     56              * network-level problems that prevent successful API requests.
     57              */
     58             case Network = 'network';
     59
     60             /**
     61              * Data serialization and deserialization failures.
     62              *
     63              * Includes JSON parsing errors, schema validation failures, data type
     64              * conversion issues, or other data format problems.
     65              */
     66             case Serialization = 'serialization';
     67
     68             /**
     69              * Parameter validation and API usage errors.
     70              *
     71              * Includes invalid parameter values, constraint violations, improper
     72              * API usage, or other validation failures before sending requests.
     73              */
     74             case Validation = 'validation';
     75
     76             /**
     77              * Create a new ClientException for this error type.
     78              *
     79              * Factory method that creates a ClientException instance with the current
     80              * error type and provided context information. This provides a convenient
     81              * way to generate typed exceptions with proper error categorization and
     82              * rich debugging context for OpenFGA API failures.
     83              *
     84              * The exception will automatically capture the correct file and line location
     85              * where this method was called (typically where `throw` occurs), ensuring
     86              * debuggers show the actual throw location rather than this factory method.
     87              *
     88              * @param RequestInterface|null  $request  The PSR-7 HTTP request that triggered the exception, if applicable
     89              * @param ResponseInterface|null $response The PSR-7 HTTP response received, if applicable
     90              * @param array<string, mixed>   $context  Additional context data including error details, parameter values, and debugging information
     91              * @param Throwable|null         $prev     The previous throwable used for exception chaining, if any
     92              *
     93              * @throws InvalidArgumentException If message translation parameters are invalid
     94              * @throws ReflectionException      If location capture fails
     95              *
     96              * @return ClientException The newly created ClientException instance with comprehensive error context
     97              */
     98             public function exception(
     99                 ?RequestInterface $request = null,
    100                 ?ResponseInterface $response = null,
    101                 array $context = [],
    102                 ?Throwable $prev = null,
    103             ): ClientException {
+   104   466x          $exception = new ClientException($this, $request, $response, $context, $prev);
+   105   466x          self::captureThrowLocation($exception);
    106
+   107   466x          return $exception;
    108             }
    109         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
