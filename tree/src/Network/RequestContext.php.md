[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestContext.php`

# `src/Network/RequestContext.php`

**100.0%** of lines covered: 9 of 9.

[View on GitHub](https://github.com/evansims/openfga-php/blob/15127cddcf7bde5100df88922aa482040319b7bf/src/Network/RequestContext.php) at `15127cd`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | no change | 100.0% | [#194 feat: bound responses and retry waits; drop unused network classes](https://github.com/evansims/openfga-php/pull/194) |
| 2026-12-16 | no change | 100.0% | [#160 fix: retry refused responses, honor Retry-After and bound result-less streams](https://github.com/evansims/openfga-php/pull/160) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Network;
      6
      7         use Override;
      8         use Psr\Http\Message\StreamInterface;
      9
     10         /**
     11          * Implementation of request context for OpenFGA API operations.
     12          *
     13          * This class provides a concrete implementation of the RequestContextInterface,
     14          * encapsulating all the information needed to construct and execute HTTP requests
     15          * to the OpenFGA API. It stores request metadata including HTTP method, URL,
     16          * headers, body content, and routing configuration in an immutable structure.
     17          *
     18          * The RequestContext serves as a data transfer object that carries request
     19          * information from the high-level API operations down to the HTTP transport
     20          * layer, ensuring that all necessary context is preserved throughout the
     21          * request processing pipeline.
     22          *
     23          * @see RequestContextInterface Request context interface
     24          */
     25         final readonly class RequestContext implements RequestContextInterface
     26         {
     27             /**
     28              * The most bytes read of the answer to an operation whose valid answers are always small, such as a check.
     29              *
     30              * @internal
     31              */
     32             public const int SMALL_RESPONSE_BYTES = 1_048_576;
     33
     34             /**
     35              * Create a new request context for an OpenFGA API operation.
     36              *
     37              * Constructs an immutable request context containing all the information
     38              * necessary to execute an HTTP request to the OpenFGA API. The context
     39              * encapsulates the request method, target URL, optional body content,
     40              * custom headers, and routing configuration.
     41              *
     42              * @param RequestMethod         $method           The HTTP method for this request (GET, POST, PUT, DELETE)
     43              * @param string                $url              The target URL path for the API operation, typically relative
     44              *                                                to the base API URL
     45              * @param StreamInterface|null  $body             Optional request body stream containing JSON data for POST/PUT
     46              *                                                operations
     47              * @param array<string, string> $headers          Custom HTTP headers to include with the request, merged with
     48              *                                                default headers
     49              * @param bool                  $useApiUrl        Whether to prepend the base API URL to the request URL (true for
     50              *                                                most operations)
     51              * @param bool                  $resendable       Whether the request may be sent again after a transport error,
     52              *                                                because repeating it has no further effect (true for a check, a
     53              *                                                read, or an assertion write that replaces; false for anything
     54              *                                                that creates something or writes tuples)
     55              * @param bool                  $retryResponses   Whether the request manager may send the request again after a
     56              *                                                429, or after a 408, 422, 502, 503 or 504 when it is resendable
     57              *                                                (false for a chunk of a non-transactional write, which is retried
     58              *                                                by the write itself)
     59              * @param int|null              $maxResponseBytes The most bytes a valid answer takes (for example 1048576), which
     60              *                                                limits the response when it is below the client's
     61              *                                                httpMaxResponseBytes, or null for the client's limit alone
     62              */
     63             public function __construct(
     64                 private RequestMethod $method,
     65                 private string $url,
     66                 private ?StreamInterface $body = null,
     67                 private array $headers = [],
     68                 private bool $useApiUrl = true,
     69                 private bool $resendable = false,
     70                 private bool $retryResponses = true,
     71                 private ?int $maxResponseBytes = null,
     72             ) {
+    73  1099x      }
     74
     75             /**
     76              * @inheritDoc
     77              */
     78             #[Override]
     79             public function getBody(): ?StreamInterface
     80             {
+    81   927x          return $this->body;
     82             }
     83
     84             /**
     85              * @inheritDoc
     86              */
     87             #[Override]
     88             public function getHeaders(): array
     89             {
+    90   850x          return $this->headers;
     91             }
     92
     93             /**
     94              * @inheritDoc
     95              */
     96             #[Override]
     97             public function getMethod(): RequestMethod
     98             {
+    99   925x          return $this->method;
    100             }
    101
    102             /**
    103              * @inheritDoc
    104              */
    105             #[Override]
    106             public function getUrl(): string
    107             {
+   108   966x          return $this->url;
    109             }
    110
    111             /**
    112              * Tell whether the request may be sent again after a transport error.
    113              *
    114              * A request that is safe to repeat, such as a check or a listing, may be handed
    115              * to the retry strategy, and is also sent again after a 408, 422, 502, 503 or 504.
    116              * Anything else is not sent again after a transport error or those statuses,
    117              * because the server may have applied the first attempt even though its answer
    118              * never arrived; it is sent again only after a 429, as retriesResponses() allows.
    119              *
    120              * @return bool True when the request may be sent again after a transport error, false when it may not
    121              */
    122             public function isResendable(): bool
    123             {
+   124   802x          return $this->resendable;
    125             }
    126
    127             /**
    128              * Read the size ceiling of this operation's answer.
    129              *
    130              * An operation whose valid answers are always small, such as a check, sets one, so a
    131              * server that answers with something huge can't exhaust memory. The response is held
    132              * to the smaller of this and the client's `httpMaxResponseBytes`.
    133              *
    134              * @return int|null The most bytes to read of the response (for example 1048576), or null for the client's limit alone
    135              */
    136             public function maxResponseBytes(): ?int
    137             {
+   138   781x          return $this->maxResponseBytes;
    139             }
    140
    141             /**
    142              * Tell whether a refused or unavailable response may be answered by sending the request again.
    143              *
    144              * When the server answers 429, the request manager waits as long as the
    145              * `Retry-After` header asks, up to 30 seconds, and sends the request again, up to
    146              * `httpMaxRetries` times. A request that is safe to repeat is also sent again
    147              * after a 408, 422, 502, 503 or 504. A chunk of a non-transactional write says
    148              * no, because the write retries each chunk itself.
    149              *
    150              * @return bool True when the request manager may retry a refused response, false when it returns the first one
    151              */
    152             public function retriesResponses(): bool
    153             {
+   154   799x          return $this->retryResponses;
    155             }
    156
    157             /**
    158              * @inheritDoc
    159              */
    160             #[Override]
    161             public function useApiUrl(): bool
    162             {
+   163   847x          return $this->useApiUrl;
    164             }
    165         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
