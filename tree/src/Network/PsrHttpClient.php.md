[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `PsrHttpClient.php`

# `src/Network/PsrHttpClient.php`

**100.0%** of lines covered: 31 of 31.

[View on GitHub](https://github.com/evansims/openfga-php/blob/48f7d283f929d0806b5f6c46375c9b056793007f/src/Network/PsrHttpClient.php) at `48f7d28`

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
     36              *
     37              * @var SensitiveParameterValue<mixed>
     38              */
     39             private SensitiveParameterValue $httpClient;
     40
     41             /**
     42              * Create a new PSR HTTP client instance.
     43              *
     44              * @param ClientInterface|null $httpClient Optional PSR-18 HTTP client; will use discovery if not provided
     45              */
     46             public function __construct(#[SensitiveParameter] ?ClientInterface $httpClient = null)
     47             {
+    48   763x          $this->httpClient = new SensitiveParameterValue($httpClient ?? $this->discoverHttpClient());
     49             }
     50
     51             /**
     52              * @inheritDoc
     53              *
     54              * @throws ClientExceptionInterface If an error happens during processing the request
     55              * @throws LogicException           If the held client is not a PSR-18 client
     56              */
     57             #[Override]
     58             public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
     59             {
+    60   718x          return HeldValue::psrClient($this->httpClient)->sendRequest($request);
     61             }
     62
     63             /**
     64              * Send a list of requests at once through the HTTPlug async client, and wait for each in turn.
     65              *
     66              * Every request is handed to sendAsyncRequest() before any is waited on, so the client
     67              * can have them all in flight together. The promises are then waited on in the order
     68              * of the requests, whatever order the responses arrive in. Each request is sent once:
     69              * nothing here retries. When sendAsyncRequest() throws a LogicException, the client
     70              * cannot send asynchronously and has sent nothing, as with Symfony's HttplugClient
     71              * without guzzlehttp/promises, so that request goes through sendRequest() instead and
     72              * its response, or what sendRequest() throws, is its result. Whatever else
     73              * sendAsyncRequest() or wait() throws for a request is that request's result and does
     74              * not stop the others. It is returned as it was thrown
     75              * and may hold the real request, credentials included, so the caller must not let it
     76              * leave the transport layer.
     77              *
     78              * @internal Only RequestManager calls this, to send a group of requests concurrently
     79              *
     80              * @param list<RequestInterface> $requests The requests to send, as they go on the wire
     81              *
     82              * @throws LogicException If the held client cannot send asynchronously; check sendsConcurrently() first
     83              *
     84              * @return list<ResponseInterface|Throwable> Each request's response, or what was thrown for it, in request order
     85              */
     86             public function sendAll(#[SensitiveParameter] array $requests): array
     87             {
+    88    38x          $client = $this->asyncClient();
     89
+    90    38x          if (! $client instanceof HttpAsyncClient) {
+    91     1x              throw new LogicException("sendAll() needs a PSR-18 client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
     92                 }
     93
+    94    37x          $pending = [];
     95
+    96    37x          foreach ($requests as $request) {
     97                     try {
+    98    34x                  $pending[] = $client->sendAsyncRequest($request);
+    99     4x              } catch (LogicException) {
+   100     3x                  $pending[] = $this->sendNow($request);
+   101     1x              } catch (Throwable $throwable) {
+   102     1x                  $pending[] = $throwable;
    103                     }
    104                 }
    105
+   106    37x          return array_map(self::settle(...), $pending);
    107             }
    108
    109             /**
    110              * Tell whether sendAll() can send requests concurrently.
    111              *
    112              * True when HTTPlug is installed and the PSR-18 client also implements its
    113              * HttpAsyncClient, as clients such as Guzzle's HTTPlug adapter or Symfony's
    114              * HttplugClient do.
    115              *
    116              * @internal Only RequestManager calls this, to choose between send() and sendAll()
    117              *
    118              * @throws LogicException If the held client is not a PSR-18 client
    119              *
    120              * @return bool True when the held client implements Http\Client\HttpAsyncClient
    121              */
    122             public function sendsConcurrently(): bool
    123             {
+   124    37x          return $this->asyncClient() instanceof HttpAsyncClient;
    125             }
    126
    127             /**
    128              * Wait for a promise and hand back its response, or what was thrown for its request.
    129              *
    130              * @param  Promise|ResponseInterface|Throwable $pending The promise sendAsyncRequest() returned, what it threw, or
    131              *                                                      the outcome of sending the request through sendRequest()
    132              * @return ResponseInterface|Throwable         The response, what was thrown for the request, or an
    133              *                                             UnexpectedValueException when the promise held something else
    134              */
    135             private static function settle(Promise | ResponseInterface | Throwable $pending): ResponseInterface | Throwable
    136             {
+   137    34x          if ($pending instanceof ResponseInterface || $pending instanceof Throwable) {
+   138     4x              return $pending;
    139                 }
    140
    141                 try {
    142                     /** @var mixed $response */
+   143    33x              $response = $pending->wait(true);
+   144     7x          } catch (Throwable $throwable) {
+   145     7x              return $throwable;
    146                 }
    147
+   148    33x          if ($response instanceof ResponseInterface) {
+   149    32x              return $response;
    150                 }
    151
+   152     1x          return new UnexpectedValueException('The HTTP client fulfilled a promise with something other than a PSR-7 response.');
    153             }
    154
    155             /**
    156              * Read the held client as an HTTPlug async client.
    157              *
    158              * @throws LogicException If the held client is not a PSR-18 client
    159              *
    160              * @return HttpAsyncClient|null The held client when HTTPlug is installed and the client implements
    161              *                              HttpAsyncClient, or null
    162              */
    163             private function asyncClient(): ?HttpAsyncClient
    164             {
+   165    47x          if (! interface_exists(HttpAsyncClient::class)) {
    166                     return null;
    167                 }
    168
+   169    47x          $client = HeldValue::psrClient($this->httpClient);
    170
+   171    47x          return $client instanceof HttpAsyncClient ? $client : null;
    172             }
    173
    174             /**
    175              * Discover an available PSR-18 HTTP client.
    176              *
    177              * Uses PSR discovery to find an available HTTP client implementation
    178              * in the current environment.
    179              *
    180              * @throws RuntimeException If no PSR-18 client can be discovered
    181              *
    182              * @return ClientInterface The discovered HTTP client
    183              */
    184             private function discoverHttpClient(): ClientInterface
    185             {
+   186     1x          $client = Discover::httpClient();
    187
+   188     1x          if (null === $client) {
    189                     throw new RuntimeException('No PSR-18 HTTP client found. Please install a PSR-18 compatible HTTP client package.');
    190                 }
    191
+   192     1x          return $client;
    193             }
    194
    195             /**
    196              * Send one request through the PSR-18 sendRequest() and hand back its response, or what was thrown for it.
    197              *
    198              * @param  RequestInterface            $request The request to send, as it goes on the wire
    199              * @return ResponseInterface|Throwable The response, or what sendRequest() threw
    200              */
    201             private function sendNow(#[SensitiveParameter] RequestInterface $request): ResponseInterface | Throwable
    202             {
    203                 try {
+   204     3x              return $this->send($request);
+   205     1x          } catch (Throwable $throwable) {
+   206     1x              return $throwable;
    207                 }
    208             }
    209         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
