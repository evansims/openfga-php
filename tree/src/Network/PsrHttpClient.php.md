[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `PsrHttpClient.php`

# `src/Network/PsrHttpClient.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/fab9cf94edd8760e45355f90fc00991942305e7b/src/Network/PsrHttpClient.php) at `fab9cf9`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-16 | no change | 100.0% | [#161 feat: write chunks concurrently through an HTTPlug async client](https://github.com/evansims/openfga-php/pull/161) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Network;
      6
      7         use Http\Client\HttpAsyncClient;
      8         use Http\Promise\Promise;
      9         use LogicException;
     10         use Override;
     11         use Psr\Http\Client\{ClientExceptionInterface, ClientInterface};
     12         use Psr\Http\Message\{RequestInterface, ResponseInterface};
     13         use RuntimeException;
     14         use SensitiveParameter;
     15         use SensitiveParameterValue;
     16         use Throwable;
     17         use UnexpectedValueException;
     18
     19         use function interface_exists;
     20
     21         /**
     22          * PSR-18 compliant HTTP client implementation.
     23          *
     24          * This implementation wraps any PSR-18 compatible HTTP client,
     25          * providing automatic discovery if no client is provided. It ensures
     26          * compatibility with various HTTP client libraries while maintaining
     27          * a consistent interface for the OpenFGA SDK. The PSR-18 client is held inside a
     28          * SensitiveParameterValue, so dump(), var_export() and an (array) cast never show it
     29          * or the requests it keeps, and serialize() throws.
     30          */
     31         final readonly class PsrHttpClient implements HttpClientInterface
     32         {
     33             /**
     34              * The underlying PSR-18 HTTP client, held so that only send() reaches it.
     35              *
     36              * @var SensitiveParameterValue<mixed>
     37              */
     38             private SensitiveParameterValue $httpClient;
     39
     40             /**
     41              * Create a new PSR HTTP client instance.
     42              *
     43              * @param ClientInterface|null $httpClient Optional PSR-18 HTTP client; will use discovery if not provided
     44              */
     45             public function __construct(#[SensitiveParameter] ?ClientInterface $httpClient = null)
     46             {
+    47   853x          $this->httpClient = new SensitiveParameterValue($httpClient ?? $this->discoverHttpClient());
     48             }
     49
     50             /**
     51              * @inheritDoc
     52              *
     53              * @throws ClientExceptionInterface If an error happens during processing the request
     54              * @throws LogicException           If the held client is not a PSR-18 client
     55              */
     56             #[Override]
     57             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
     58             {
+    59   807x          return HeldValue::psrClient($this->httpClient)->sendRequest($request);
     60             }
     61
     62             /**
     63              * Send a list of requests at once through the HTTPlug async client, and wait for each in turn.
     64              *
     65              * Every request is handed to sendAsyncRequest() before any is waited on, so the client
     66              * can have them all in flight together. The promises are then waited on in the order
     67              * of the requests, whatever order the responses arrive in. Each request is sent once:
     68              * nothing here retries. When sendAsyncRequest() throws a LogicException, the client
     69              * cannot send asynchronously and has sent nothing, as with Symfony's HttplugClient
     70              * without guzzlehttp/promises, so that request goes through sendRequest() instead and
     71              * its response, or what sendRequest() throws, is its result. Whatever else
     72              * sendAsyncRequest() or wait() throws for a request is that request's result and does
     73              * not stop the others. It is returned as it was thrown
     74              * and may hold the real request, credentials included, so the caller must not let it
     75              * leave the transport layer.
     76              *
     77              * @internal Only RequestManager calls this, to send a group of requests concurrently
     78              *
     79              * @param list<RequestInterface> $requests The requests to send, as they go on the wire
     80              *
     81              * @throws LogicException If the held client cannot send asynchronously; check sendsConcurrently() first
     82              *
     83              * @return list<ResponseInterface|Throwable> Each request's response, or what was thrown for it, in request order
     84              */
     85             public function sendAll(#[SensitiveParameter] array $requests): array
     86             {
+    87    39x          $client = $this->asyncClient();
     88
+    89    39x          if (! $client instanceof HttpAsyncClient) {
+    90     1x              throw new LogicException("sendAll() needs a PSR-18 client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
     91                 }
     92
+    93    38x          $pending = [];
     94
+    95    38x          foreach ($requests as $request) {
     96                     try {
+    97    35x                  $pending[] = $client->sendAsyncRequest($request);
+    98     4x              } catch (LogicException) {
+    99     3x                  $pending[] = $this->sendNow($request);
+   100     1x              } catch (Throwable $throwable) {
+   101     1x                  $pending[] = $throwable;
    102                     }
    103                 }
    104
+   105    38x          return array_map(self::settle(...), $pending);
    106             }
    107
    108             /**
    109              * Tell whether sendAll() can send requests concurrently.
    110              *
    111              * True when HTTPlug is installed and the PSR-18 client also implements its
    112              * HttpAsyncClient, as clients such as Guzzle's HTTPlug adapter or Symfony's
    113              * HttplugClient do.
    114              *
    115              * @internal Only RequestManager calls this, to choose between send() and sendAll()
    116              *
    117              * @throws LogicException If the held client is not a PSR-18 client
    118              *
    119              * @return bool True when the held client implements Http\Client\HttpAsyncClient
    120              */
    121             public function sendsConcurrently(): bool
    122             {
+   123    38x          return $this->asyncClient() instanceof HttpAsyncClient;
    124             }
    125
    126             /**
    127              * Wait for a promise and hand back its response, or what was thrown for its request.
    128              *
    129              * @param  Promise|ResponseInterface|Throwable $pending The promise sendAsyncRequest() returned, what it threw, or
    130              *                                                      the outcome of sending the request through sendRequest()
    131              * @return ResponseInterface|Throwable         The response, what was thrown for the request, or an
    132              *                                             UnexpectedValueException when the promise held something else
    133              */
    134             private static function settle(Promise | ResponseInterface | Throwable $pending): ResponseInterface | Throwable
    135             {
+   136    35x          if ($pending instanceof ResponseInterface || $pending instanceof Throwable) {
+   137     4x              return $pending;
    138                 }
    139
    140                 try {
    141                     /** @var mixed $response */
+   142    34x              $response = $pending->wait(true);
+   143     7x          } catch (Throwable $throwable) {
+   144     7x              return $throwable;
    145                 }
    146
+   147    34x          if ($response instanceof ResponseInterface) {
+   148    33x              return $response;
    149                 }
    150
+   151     1x          return new UnexpectedValueException('The HTTP client fulfilled a promise with something other than a PSR-7 response.');
    152             }
    153
    154             /**
    155              * Read the held client as an HTTPlug async client.
    156              *
    157              * @throws LogicException If the held client is not a PSR-18 client
    158              *
    159              * @return HttpAsyncClient|null The held client when HTTPlug is installed and the client implements
    160              *                              HttpAsyncClient, or null
    161              */
    162             private function asyncClient(): ?HttpAsyncClient
    163             {
+   164    48x          if (! interface_exists(HttpAsyncClient::class)) {
    165                     return null;
    166                 }
    167
+   168    48x          $client = HeldValue::psrClient($this->httpClient);
    169
+   170    48x          return $client instanceof HttpAsyncClient ? $client : null;
    171             }
    172
    173             /**
    174              * Discover an available PSR-18 HTTP client.
    175              *
    176              * Uses PSR discovery to find an available HTTP client implementation
    177              * in the current environment. A Symfony client found this way does not follow redirects.
    178              *
    179              * @throws RuntimeException If no PSR-18 client can be discovered
    180              *
    181              * @return ClientInterface The discovered HTTP client
    182              */
    183             private function discoverHttpClient(): ClientInterface
    184             {
+   185     2x          $client = DiscoveredHttpClient::find();
    186
+   187     2x          if (null === $client) {
    188                     throw new RuntimeException('No PSR-18 HTTP client found. Please install a PSR-18 compatible HTTP client package.');
    189                 }
    190
+   191     2x          return $client;
    192             }
    193
    194             /**
    195              * Send one request through the PSR-18 sendRequest() and hand back its response, or what was thrown for it.
    196              *
    197              * @param  RequestInterface            $request The request to send, as it goes on the wire
    198              * @return ResponseInterface|Throwable The response, or what sendRequest() threw
    199              */
    200             private function sendNow(#[SensitiveParameter] RequestInterface $request): ResponseInterface | Throwable
    201             {
    202                 try {
+   203     3x              return $this->send($request);
+   204     1x          } catch (Throwable $throwable) {
+   205     1x              return $throwable;
    206                 }
    207             }
    208         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
