[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `NetworkError.php`

# `src/Exceptions/NetworkError.php`

**100.0%** of lines covered: 3 of 3.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Exceptions/NetworkError.php) at `58d607d`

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
     13          * Network error types for the OpenFGA SDK.
     14          *
     15          * Defines specific network and HTTP-related failures that can occur when
     16          * communicating with the OpenFGA API, including HTTP status code errors,
     17          * request failures, and timeouts. Each case provides a factory method
     18          * to create the corresponding NetworkException.
     19          *
     20          * Network errors represent failures in HTTP communication with the OpenFGA
     21          * service, ranging from client-side request errors to server-side failures.
     22          * These errors often contain valuable debugging information in the HTTP
     23          * response, including error messages and suggested remediation steps.
     24          *
     25          * @see https://openfga.dev/docs/getting-started/setup-openfga OpenFGA Setup Guide
     26          * @see NetworkException Concrete exception implementation
     27          */
     28         enum NetworkError: string
     29         {
     30             use ExceptionLocationTrait;
     31
     32             /**
     33              * HTTP 409 Conflict - Resource conflicts with current state.
     34              *
     35              * Indicates that the request conflicts with the current state of the
     36              * target resource, often due to concurrent modifications.
     37              */
     38             case Conflict = 'http_409';
     39
     40             /**
     41              * HTTP 403 Forbidden - Access denied to the requested resource.
     42              *
     43              * The server understood the request but refuses to authorize it,
     44              * typically due to insufficient permissions.
     45              */
     46             case Forbidden = 'http_403';
     47
     48             /**
     49              * HTTP 400 Bad Request - Invalid request format or parameters.
     50              *
     51              * The server cannot process the request due to malformed syntax,
     52              * invalid parameters, or missing required data.
     53              */
     54             case Invalid = 'http_400';
     55
     56             /**
     57              * General request failure not related to HTTP status codes.
     58              *
     59              * Represents network-level failures such as DNS resolution errors,
     60              * connection timeouts, or other transport-level issues.
     61              */
     62             case Request = 'request_failed';
     63
     64             /**
     65              * HTTP 500 Internal Server Error - Server-side processing failure.
     66              *
     67              * Indicates that the server encountered an unexpected condition
     68              * that prevented it from fulfilling the request.
     69              */
     70             case Server = 'http_500';
     71
     72             /**
     73              * HTTP 422 Unprocessable Entity - Request timeout or processing limit exceeded.
     74              *
     75              * The server understands the request but cannot process it due to
     76              * timeout constraints or processing limits being exceeded.
     77              */
     78             case Timeout = 'http_422';
     79
     80             /**
     81              * HTTP 401 Unauthorized - Authentication required or failed.
     82              *
     83              * The request requires valid authentication credentials that
     84              * were not provided or are no longer valid.
     85              */
     86             case Unauthenticated = 'http_401';
     87
     88             /**
     89              * HTTP 404 Not Found - Requested endpoint or resource does not exist.
     90              *
     91              * The server cannot find the requested resource, which may indicate
     92              * an invalid API endpoint or a resource that has been deleted.
     93              */
     94             case UndefinedEndpoint = 'http_404';
     95
     96             /**
     97              * Unexpected network error that doesn't fit other categories.
     98              *
     99              * Represents unusual network conditions or errors that are not
    100              * covered by the standard HTTP status code categories.
    101              */
    102             case Unexpected = 'unexpected';
    103
    104             /**
    105              * Create a new NetworkException for this error type.
    106              *
    107              * Factory method that creates a NetworkException instance with the current
    108              * error type and provided context information. This provides a convenient
    109              * way to generate typed exceptions with proper error categorization and
    110              * rich debugging context for OpenFGA network failures.
    111              *
    112              * The exception will automatically capture the correct file and line location
    113              * where this method was called (typically where `throw` occurs), ensuring
    114              * debuggers show the actual throw location rather than this factory method.
    115              *
    116              * @param RequestInterface|null  $request  The PSR-7 HTTP request that triggered the network failure, if applicable
    117              * @param ResponseInterface|null $response The PSR-7 HTTP response containing error details, if applicable
    118              * @param array<string, mixed>   $context  Additional context data including network details, error information, and debugging data
    119              * @param Throwable|null         $prev     The previous throwable used for exception chaining, if any
    120              *
    121              * @throws InvalidArgumentException If message translation parameters are invalid
    122              * @throws ReflectionException      If location capture fails
    123              *
    124              * @return NetworkException The newly created NetworkException instance with comprehensive error context
    125              */
    126             public function exception(
    127                 ?RequestInterface $request = null,
    128                 ?ResponseInterface $response = null,
    129                 array $context = [],
    130                 ?Throwable $prev = null,
    131             ): NetworkException {
+   132   690x          $exception = new NetworkException($this, $request, $response, $context, $prev);
+   133   690x          self::captureThrowLocation($exception);
    134
+   135   690x          return $exception;
    136             }
    137         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
