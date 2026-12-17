[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `PsrHttpClient.php`

# `src/Network/PsrHttpClient.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/6b05b0c9bc98adc36c0397a55ae741ee5c1a706e/src/Network/PsrHttpClient.php) at `6b05b0c`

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
     13         use PsrDiscovery\Discover;
     14         use RuntimeException;
     15         use SensitiveParameter;
     16         use SensitiveParameterValue;
     17         use Throwable;
     18         use UnexpectedValueException;
     19
     20         use function interface_exists;
     21
     22         /**
     23          * PSR-18 compliant HTTP client implementation.
     24          *
     25          * This implementation wraps any PSR-18 compatible HTTP client,
     26          * providing automatic discovery if no client is provided. It ensures
     27          * compatibility with various HTTP client libraries while maintaining
     28          * a consistent interface for the OpenFGA SDK. The PSR-18 client is held inside a
     29          * SensitiveParameterValue, so dump(), var_export() and an (array) cast never show it
     30          * or the requests it keeps, and serialize() throws.
     31          */
     32         final readonly class PsrHttpClient implements HttpClientInterface
     33         {
     34             /**
     35              * The underlying PSR-18 HTTP client, held so that only send() reaches it.
     36              */
     37             private SensitiveParameterValue $httpClient;
     38
     39             /**
     40              * Create a new PSR HTTP client instance.
     41              *
     42              * @param ClientInterface|null $httpClient Optional PSR-18 HTTP client; will use discovery if not provided
     43              */
     44             public function __construct(#[SensitiveParameter] ?ClientInterface $httpClient = null)
     45             {
+    46   494x          $this->httpClient = new SensitiveParameterValue($httpClient ?? $this->discoverHttpClient());
     47             }
     48
     49             /**
     50              * @inheritDoc
     51              *
     52              * @throws ClientExceptionInterface If an error happens during processing the request
     53              * @throws LogicException           If the held client is not a PSR-18 client
     54              */
     55             #[Override]
     56             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
     57             {
+    58   450x          return HeldValue::psrClient($this->httpClient)->sendRequest($request);
     59             }
     60
     61             /**
     62              * Send a list of requests at once through the HTTPlug async client, and wait for each in turn.
     63              *
     64              * Every request is handed to sendAsyncRequest() before any is waited on, so the client
     65              * can have them all in flight together. The promises are then waited on in the order
     66              * of the requests, whatever order the responses arrive in. Each request is sent once:
     67              * nothing here retries. When sendAsyncRequest() throws a LogicException, the client
     68              * cannot send asynchronously and has sent nothing, as with Symfony's HttplugClient
     69              * without guzzlehttp/promises, so that request goes through sendRequest() instead and
     70              * its response, or what sendRequest() throws, is its result. Whatever else
     71              * sendAsyncRequest() or wait() throws for a request is that request's result and does
     72              * not stop the others. It is returned as it was thrown
     73              * and may hold the real request, credentials included, so the caller must not let it
     74              * leave the transport layer.
     75              *
     76              * @internal Only RequestManager calls this, to send a group of requests concurrently
     77              *
     78              * @param list<RequestInterface> $requests The requests to send, as they go on the wire
     79              *
     80              * @throws LogicException If the held client cannot send asynchronously; check sendsConcurrently() first
     81              *
     82              * @return list<ResponseInterface|Throwable> Each request's response, or what was thrown for it, in request order
     83              */
     84             public function sendAll(#[SensitiveParameter] array $requests): array
     85             {
+    86    37x          $client = $this->asyncClient();
     87
+    88    37x          if (! $client instanceof HttpAsyncClient) {
+    89     1x              throw new LogicException("sendAll() needs a PSR-18 client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
     90                 }
     91
+    92    36x          $pending = [];
     93
+    94    36x          foreach ($requests as $request) {
     95                     try {
+    96    33x                  $pending[] = $client->sendAsyncRequest($request);
+    97     4x              } catch (LogicException) {
+    98     3x                  $pending[] = $this->sendNow($request);
+    99     1x              } catch (Throwable $throwable) {
+   100     1x                  $pending[] = $throwable;
    101                     }
    102                 }
    103
+   104    36x          return array_map(self::settle(...), $pending);
    105             }
    106
    107             /**
    108              * Tell whether sendAll() can send requests concurrently.
    109              *
    110              * True when HTTPlug is installed and the PSR-18 client also implements its
    111              * HttpAsyncClient, as clients such as Guzzle's HTTPlug adapter or Symfony's
    112              * HttplugClient do.
    113              *
    114              * @internal Only RequestManager calls this, to choose between send() and sendAll()
    115              *
    116              * @throws LogicException If the held client is not a PSR-18 client
    117              *
    118              * @return bool True when the held client implements Http\Client\HttpAsyncClient
    119              */
    120             public function sendsConcurrently(): bool
    121             {
+   122    36x          return $this->asyncClient() instanceof HttpAsyncClient;
    123             }
    124
    125             /**
    126              * Wait for a promise and hand back its response, or what was thrown for its request.
    127              *
    128              * @param  Promise|ResponseInterface|Throwable $pending The promise sendAsyncRequest() returned, what it threw, or
    129              *                                                      the outcome of sending the request through sendRequest()
    130              * @return ResponseInterface|Throwable         The response, what was thrown for the request, or an
    131              *                                             UnexpectedValueException when the promise held something else
    132              */
    133             private static function settle(Promise | ResponseInterface | Throwable $pending): ResponseInterface | Throwable
    134             {
+   135    33x          if ($pending instanceof ResponseInterface || $pending instanceof Throwable) {
+   136     4x              return $pending;
    137                 }
    138
    139                 try {
    140                     /** @var mixed $response */
+   141    32x              $response = $pending->wait(true);
+   142     7x          } catch (Throwable $throwable) {
+   143     7x              return $throwable;
    144                 }
    145
+   146    32x          if ($response instanceof ResponseInterface) {
+   147    31x              return $response;
    148                 }
    149
+   150     1x          return new UnexpectedValueException('The HTTP client fulfilled a promise with something other than a PSR-7 response.');
    151             }
    152
    153             /**
    154              * Read the held client as an HTTPlug async client.
    155              *
    156              * @throws LogicException If the held client is not a PSR-18 client
    157              *
    158              * @return HttpAsyncClient|null The held client when HTTPlug is installed and the client implements
    159              *                              HttpAsyncClient, or null
    160              */
    161             private function asyncClient(): ?HttpAsyncClient
    162             {
+   163    46x          if (! interface_exists(HttpAsyncClient::class)) {
    164                     return null;
    165                 }
    166
+   167    46x          $client = HeldValue::psrClient($this->httpClient);
    168
+   169    46x          return $client instanceof HttpAsyncClient ? $client : null;
    170             }
    171
    172             /**
    173              * Discover an available PSR-18 HTTP client.
    174              *
    175              * Uses PSR discovery to find an available HTTP client implementation
    176              * in the current environment.
    177              *
    178              * @throws RuntimeException If no PSR-18 client can be discovered
    179              *
    180              * @return ClientInterface The discovered HTTP client
    181              */
    182             private function discoverHttpClient(): ClientInterface
    183             {
+   184     1x          $client = Discover::httpClient();
    185
+   186     1x          if (null === $client) {
    187                     throw new RuntimeException('No PSR-18 HTTP client found. Please install a PSR-18 compatible HTTP client package.');
    188                 }
    189
+   190     1x          return $client;
    191             }
    192
    193             /**
    194              * Send one request through the PSR-18 sendRequest() and hand back its response, or what was thrown for it.
    195              *
    196              * @param  RequestInterface            $request The request to send, as it goes on the wire
    197              * @return ResponseInterface|Throwable The response, or what sendRequest() threw
    198              */
    199             private function sendNow(#[SensitiveParameter] RequestInterface $request): ResponseInterface | Throwable
    200             {
    201                 try {
+   202     3x              return $this->send($request);
+   203     1x          } catch (Throwable $throwable) {
+   204     1x              return $throwable;
    205                 }
    206             }
    207         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
