[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Network](README.md) / `HeldValue.php`

# `src/Network/HeldValue.php`

**100.0%** of lines covered: 12 of 12.

[View on GitHub](https://github.com/evansims/openfga-php/blob/58d607d424188299c9373ade314102d3b89c2ff0/src/Network/HeldValue.php) at `58d607d`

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
      7         use LogicException;
      8         use Psr\Http\Client\ClientInterface;
      9         use Psr\Http\Message\RequestInterface;
     10         use SensitiveParameterValue;
     11
     12         use function is_string;
     13
     14         /**
     15          * Read a value the SDK keeps inside a SensitiveParameterValue, as the type it must have.
     16          *
     17          * The SDK holds every credential, the PSR-18 client it was given, its wrapper, and requests
     18          * that carry real headers inside a SensitiveParameterValue, so that no dumper shows them.
     19          * getValue() returns mixed, so each reader here checks the held value's type and hands it
     20          * back typed. The SDK only ever stores the type it reads back, so the LogicException
     21          * marks a bug in the SDK, not something a caller can cause.
     22          *
     23          * @internal Only the SDK's own classes call this, to read the values they hold
     24          */
     25         final class HeldValue
     26         {
     27             /**
     28              * Read a held HTTP client wrapper.
     29              *
     30              * @param SensitiveParameterValue<mixed> $held The wrapper as the SDK holds it (for example a PsrHttpClient)
     31              *
     32              * @throws LogicException If the held value is not an HttpClientInterface
     33              *
     34              * @return HttpClientInterface The held wrapper
     35              */
     36             public static function httpClient(SensitiveParameterValue $held): HttpClientInterface
     37             {
+    38   800x          if ($held->getValue() instanceof HttpClientInterface) {
+    39   799x              return $held->getValue();
     40                 }
     41
+    42     1x          throw new LogicException('The held value must be an HttpClientInterface.');
     43             }
     44
     45             /**
     46              * Read a held PSR-18 client.
     47              *
     48              * @param SensitiveParameterValue<mixed> $held The client as the SDK holds it (for example the one given to a Client)
     49              *
     50              * @throws LogicException If the held value is not a PSR-18 client
     51              *
     52              * @return ClientInterface The held client
     53              */
     54             public static function psrClient(SensitiveParameterValue $held): ClientInterface
     55             {
+    56   897x          if ($held->getValue() instanceof ClientInterface) {
+    57   896x              return $held->getValue();
     58                 }
     59
+    60     1x          throw new LogicException('The held value must be a PSR-18 client.');
     61             }
     62
     63             /**
     64              * Read a held PSR-7 request.
     65              *
     66              * @param SensitiveParameterValue<mixed> $held The request as the SDK holds it, real headers included
     67              *
     68              * @throws LogicException If the held value is not a PSR-7 request
     69              *
     70              * @return RequestInterface The held request
     71              */
     72             public static function request(SensitiveParameterValue $held): RequestInterface
     73             {
+    74   779x          if ($held->getValue() instanceof RequestInterface) {
+    75   778x              return $held->getValue();
     76                 }
     77
+    78     1x          throw new LogicException('The held value must be a PSR-7 request.');
     79             }
     80
     81             /**
     82              * Read a held string.
     83              *
     84              * @param SensitiveParameterValue<mixed> $held The string as the SDK holds it (for example a client secret)
     85              *
     86              * @throws LogicException If the held value is not a string
     87              *
     88              * @return string The held string
     89              */
     90             public static function string(SensitiveParameterValue $held): string
     91             {
+    92   245x          if (is_string($held->getValue())) {
+    93   244x              return $held->getValue();
     94                 }
     95
+    96     1x          throw new LogicException('The held value must be a string.');
     97             }
     98         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
