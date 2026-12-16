[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `RequestContext.php`

# `src/Network/RequestContext.php`

**100.0%** of lines covered: 7 of 7.

[View on GitHub](https://github.com/evansims/openfga-php/blob/471fa586f6f3ec67442b803b95db5960ee285ec2/src/Network/RequestContext.php) at `471fa58`

## Uncovered lines

None.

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
     35              * @param RequestMethod         $method     The HTTP method for this request (GET, POST, PUT, DELETE)
     36              * @param string                $url        The target URL path for the API operation, typically relative to the
     37              *                                          base API URL
     38              * @param StreamInterface|null  $body       Optional request body stream containing JSON data for POST/PUT
     39              *                                          operations
     40              * @param array<string, string> $headers    Custom HTTP headers to include with the request, merged with default
     41              *                                          headers
     42              * @param bool                  $useApiUrl  Whether to prepend the base API URL to the request URL (true for most
     43              *                                          operations)
     44              * @param bool                  $resendable Whether the request may be sent again after a transport error, because
     45              *                                          repeating it has no further effect (true for a check, a read, or an
     46              *                                          assertion write that replaces; false for anything that creates
     47              *                                          something or writes tuples)
     48              */
     49             public function __construct(
     50                 private RequestMethod $method,
     51                 private string $url,
     52                 private ?StreamInterface $body = null,
     53                 private array $headers = [],
     54                 private bool $useApiUrl = true,
     55                 private bool $resendable = false,
     56             ) {
+    57   543x      }
     58
     59             /**
     60              * @inheritDoc
     61              */
     62             #[Override]
     63             public function getBody(): ?StreamInterface
     64             {
+    65   446x          return $this->body;
     66             }
     67
     68             /**
     69              * @inheritDoc
     70              */
     71             #[Override]
     72             public function getHeaders(): array
     73             {
+    74   384x          return $this->headers;
     75             }
     76
     77             /**
     78              * @inheritDoc
     79              */
     80             #[Override]
     81             public function getMethod(): RequestMethod
     82             {
+    83   426x          return $this->method;
     84             }
     85
     86             /**
     87              * @inheritDoc
     88              */
     89             #[Override]
     90             public function getUrl(): string
     91             {
+    92   460x          return $this->url;
     93             }
     94
     95             /**
     96              * Tell whether the request may be sent again after a transport error.
     97              *
     98              * A request that is safe to repeat, such as a check or a listing, may be handed
     99              * to the retry strategy. Anything else is sent once, because the server may have
    100              * applied the first attempt even though its answer never arrived.
    101              *
    102              * @return bool True when the retry strategy may send the request again, false when it is sent once
    103              */
    104             public function isResendable(): bool
    105             {
+   106   341x          return $this->resendable;
    107             }
    108
    109             /**
    110              * @inheritDoc
    111              */
    112             #[Override]
    113             public function useApiUrl(): bool
    114             {
+   115   386x          return $this->useApiUrl;
    116             }
    117         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
