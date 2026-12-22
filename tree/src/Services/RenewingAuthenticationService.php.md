[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Services](README.md) / `RenewingAuthenticationService.php`

# `src/Services/RenewingAuthenticationService.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/693d5ea7a7f6c6546f2ea14cc1a25b66ecb7a769/src/Services/RenewingAuthenticationService.php) at `693d5ea`

## Uncovered lines

None.

## History

| Date | Change | Coverage | Pull request |
| :--- | ---: | ---: | :--- |
| 2026-12-22 | added | 100.0% | [#192 fix: harden the SDK against hostile servers and credential exposure](https://github.com/evansims/openfga-php/pull/192) |

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Services;
      6
      7         use Fiber;
      8         use LogicException;
      9         use OpenFGA\Authentication\ClientCredentialAuthentication;
     10         use OpenFGA\Network\RequestContext;
     11         use Override;
     12         use Psr\Http\Message\{ResponseInterface as HttpResponseInterface, StreamFactoryInterface};
     13         use SensitiveParameter;
     14         use WeakMap;
     15
     16         /**
     17          * Authentication service that can replace a client credentials token the API server refused.
     18          *
     19          * An issuer can revoke a token long before it expires. Without this, a worker that holds
     20          * such a token would fail every call until the expiry it was given. The service hands out
     21          * headers exactly as the service it wraps does, and lets the request manager discard the
     22          * token behind a 401 so that the next header carries a new one. It allows that once per
     23          * SDK call, so a server that refuses every token costs one extra request, not a loop.
     24          *
     25          * @internal Only Client builds this, around the authentication service it creates for client credentials
     26          */
     27         final readonly class RenewingAuthenticationService implements AuthenticationServiceInterface
     28         {
     29             /**
     30              * Whether the call each Fiber is making has renewed the token, keyed by the Fiber, or by this service outside one.
     31              *
     32              * @var WeakMap<object, bool>
     33              */
     34             private WeakMap $renewed;
     35
     36             /**
     37              * Create a service that renews the token of a client credentials strategy.
     38              *
     39              * @param AuthenticationServiceInterface $service        The service that produces the headers from the strategy
     40              * @param ClientCredentialAuthentication $authentication The strategy whose token is discarded when it is refused
     41              */
     42             public function __construct(
     43                 private AuthenticationServiceInterface $service,
     44                 private ClientCredentialAuthentication $authentication,
     45             ) {
     46                 /** @var WeakMap<object, bool> $renewed */
+    47   109x          $renewed = new WeakMap;
+    48   109x          $this->renewed = $renewed;
     49             }
     50
     51             /**
     52              * Run one SDK call, which may renew the token once.
     53              *
     54              * A call made while another runs in the same Fiber, such as one from an event listener,
     55              * may renew the token once itself and leaves the outer call's allowance as it was.
     56              *
     57              * @template T
     58              *
     59              * @param  callable(): T $call The work of the call
     60              * @return T             What the work returns
     61              */
     62             public function duringCall(callable $call): mixed
     63             {
+    64   107x          $caller = $this->caller();
+    65   107x          $outer = $this->renewed[$caller] ?? null;
+    66   107x          $this->renewed[$caller] = false;
     67
     68                 try {
+    69   107x              return $call();
     70                 } finally {
+    71   107x              if (null === $outer) {
+    72   107x                  unset($this->renewed[$caller]);
     73                     } else {
+    74     1x                  $this->renewed[$caller] = $outer;
     75                     }
     76                 }
     77             }
     78
     79             /**
     80              * @inheritDoc
     81              */
     82             #[Override]
     83             public function getAuthorizationHeader(
     84                 StreamFactoryInterface $streamFactory,
     85                 ?callable $requestSender = null,
     86             ): ?string {
+    87   106x          return $this->service->getAuthorizationHeader($streamFactory, $requestSender);
     88             }
     89
     90             /**
     91              * Discard the token behind a refused header, unless this call has already renewed one.
     92              *
     93              * When the strategy holds another token by now, because another call renewed it, that
     94              * token is kept and is what the next header carries.
     95              *
     96              * @param string $refused The Authorization header the server answered with 401 (for example 'Bearer abc')
     97              *
     98              * @throws LogicException If the held token's value is not a string
     99              *
    100              * @return bool True when the request should be sent again with a new header; false when this call has renewed
    101              *              the token before, or no call is running
    102              */
    103             public function renew(#[SensitiveParameter] string $refused): bool
    104             {
+   105    21x          $caller = $this->caller();
    106
+   107    21x          if ($this->renewed[$caller] ?? true) {
+   108     6x              return false;
    109                 }
    110
+   111    20x          $this->renewed[$caller] = true;
    112
+   113    20x          if ($this->authentication->getAuthorizationHeader() === $refused) {
+   114    19x              $this->authentication->clearToken();
    115                 }
    116
+   117    20x          return true;
    118             }
    119
    120             /**
    121              * @inheritDoc
    122              */
    123             #[Override]
    124             public function sendAuthenticationRequest(
    125                 #[SensitiveParameter]
    126                 RequestContext $context,
    127                 callable $requestSender,
    128             ): HttpResponseInterface {
+   129     1x          return $this->service->sendAuthenticationRequest($context, $requestSender);
    130             }
    131
    132             /**
    133              * Name whoever is making the current call.
    134              *
    135              * @return object The running Fiber, or this service outside any Fiber
    136              */
    137             private function caller(): object
    138             {
+   139   108x          return Fiber::getCurrent() ?? $this;
    140             }
    141         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
