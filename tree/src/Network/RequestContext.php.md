[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestContext.php`

# `src/Network/RequestContext.php`

**100.0%** of lines covered: 8 of 8.

[View on GitHub](https://github.com/evansims/openfga-php/blob/c30c84f82bbd555639931078447b1c9bb1fbf7d9/src/Network/RequestContext.php) at `c30c84f`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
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
     28              * Create a new request context for an OpenFGA API operation.
     29              *
     30              * Constructs an immutable request context containing all the information
     31              * necessary to execute an HTTP request to the OpenFGA API. The context
     32              * encapsulates the request method, target URL, optional body content,
     33              * custom headers, and routing configuration.
     34              *
     35              * @param RequestMethod         $method         The HTTP method for this request (GET, POST, PUT, DELETE)
     36              * @param string                $url            The target URL path for the API operation, typically relative
     37              *                                              to the base API URL
     38              * @param StreamInterface|null  $body           Optional request body stream containing JSON data for POST/PUT
     39              *                                              operations
     40              * @param array<string, string> $headers        Custom HTTP headers to include with the request, merged with
     41              *                                              default headers
     42              * @param bool                  $useApiUrl      Whether to prepend the base API URL to the request URL (true for
     43              *                                              most operations)
     44              * @param bool                  $resendable     Whether the request may be sent again after a transport error,
     45              *                                              because repeating it has no further effect (true for a check, a
     46              *                                              read, or an assertion write that replaces; false for anything
     47              *                                              that creates something or writes tuples)
     48              * @param bool                  $retryResponses Whether the request manager may send the request again after a
     49              *                                              429, or after a 408, 422, 502, 503 or 504 when it is resendable
     50              *                                              (false for a chunk of a non-transactional write, which is retried
     51              *                                              by the write itself)
     52              */
     53             public function __construct(
     54                 private RequestMethod $method,
     55                 private string $url,
     56                 private ?StreamInterface $body = null,
     57                 private array $headers = [],
     58                 private bool $useApiUrl = true,
     59                 private bool $resendable = false,
     60                 private bool $retryResponses = true,
     61             ) {
+    62   634x      }
     63
     64             /**
     65              * @inheritDoc
     66              */
     67             #[Override]
     68             public function getBody(): ?StreamInterface
     69             {
+    70   532x          return $this->body;
     71             }
     72
     73             /**
     74              * @inheritDoc
     75              */
     76             #[Override]
     77             public function getHeaders(): array
     78             {
+    79   470x          return $this->headers;
     80             }
     81
     82             /**
     83              * @inheritDoc
     84              */
     85             #[Override]
     86             public function getMethod(): RequestMethod
     87             {
+    88   512x          return $this->method;
     89             }
     90
     91             /**
     92              * @inheritDoc
     93              */
     94             #[Override]
     95             public function getUrl(): string
     96             {
+    97   546x          return $this->url;
     98             }
     99
    100             /**
    101              * Tell whether the request may be sent again after a transport error.
    102              *
    103              * A request that is safe to repeat, such as a check or a listing, may be handed
    104              * to the retry strategy, and is also sent again after a 408, 422, 502, 503 or 504.
    105              * Anything else is not sent again after a transport error or those statuses,
    106              * because the server may have applied the first attempt even though its answer
    107              * never arrived; it is sent again only after a 429, as retriesResponses() allows.
    108              *
    109              * @return bool True when the request may be sent again after a transport error, false when it may not
    110              */
    111             public function isResendable(): bool
    112             {
+   113   427x          return $this->resendable;
    114             }
    115
    116             /**
    117              * Tell whether a refused or unavailable response may be answered by sending the request again.
    118              *
    119              * When the server answers 429, the request manager waits as long as the
    120              * `Retry-After` header asks, up to 30 seconds, and sends the request again, up to
    121              * `httpMaxRetries` times. A request that is safe to repeat is also sent again
    122              * after a 408, 422, 502, 503 or 504. A chunk of a non-transactional write says
    123              * no, because the write retries each chunk itself.
    124              *
    125              * @return bool True when the request manager may retry a refused response, false when it returns the first one
    126              */
    127             public function retriesResponses(): bool
    128             {
+   129   430x          return $this->retryResponses;
    130             }
    131
    132             /**
    133              * @inheritDoc
    134              */
    135             #[Override]
    136             public function useApiUrl(): bool
    137             {
+   138   472x          return $this->useApiUrl;
    139             }
    140         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
