[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Integration](README.md) / `ServiceProvider.php`

# `src/Integration/ServiceProvider.php`

**100.0%** of lines covered: 18 of 18.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Integration/ServiceProvider.php) at `47f6198`

## Uncovered lines

None.

## Source

Lines starting with + (green) ran during the tests, lines starting with - (red) never ran, and unmarked lines are not executable. The column after the line number is how many times the line ran.

```diff
      1         <?php
      2
      3         declare(strict_types=1);
      4
      5         namespace OpenFGA\Integration;
      6
      7         use ArrayAccess;
      8         use OpenFGA\{ClientInterface};
      9         use OpenFGA\Network\{RequestManagerInterface};
     10         use OpenFGA\Observability\{TelemetryInterface};
     11         use OpenFGA\Schemas\{SchemaValidator, SchemaValidatorInterface};
     12         use OpenFGA\{Transformer, TransformerInterface};
     13
     14         /**
     15          * Service provider for automatic dependency injection container registration.
     16          *
     17          * This class enables automatic registration of OpenFGA services in frameworks
     18          * that support the tbachert/spi service provider interface pattern.
     19          *
     20          * @see https://packagist.org/packages/tbachert/spi
     21          */
     22         final readonly class ServiceProvider
     23         {
     24             /**
     25              * Register OpenFGA services with the dependency injection container.
     26              *
     27              * This method registers the core OpenFGA interfaces with their default
     28              * implementations, enabling automatic dependency resolution in SPI-compatible
     29              * frameworks.
     30              *
     31              * Note: This service provider registers basic implementations that work
     32              * without configuration. For production use, you should override these
     33              * registrations with properly configured instances.
     34              *
     35              * Services registered:
     36              * - TelemetryInterface: null telemetry provider (can be overridden)
     37              * - TransformerInterface: DSL to model transformation
     38              * - SchemaValidatorInterface: JSON schema validation for models
     39              *
     40              * Services NOT registered (require configuration):
     41              * - ClientInterface: Requires URL and authentication configuration
     42              * - RequestManagerInterface: Requires URL and retry configuration
     43              *
     44              * @param object $container The dependency injection container
     45              */
     46             public function register(object $container): void
     47             {
     48                 // Register telemetry (defaults to null, can be overridden)
+    49     8x          $this->registerService($container, TelemetryInterface::class, static fn (): ?TelemetryInterface => null);
     50
     51                 // Register DSL transformer
+    52     8x          $this->registerService($container, TransformerInterface::class, static fn (): Transformer => new Transformer);
     53
     54                 // Register schema validator
+    55     8x          $this->registerService($container, SchemaValidatorInterface::class, static fn (): SchemaValidator => new SchemaValidator);
     56             }
     57
     58             /**
     59              * Register a service with the container using common DI container methods.
     60              *
     61              * This method attempts to register services using common dependency injection
     62              * container interfaces and methods. It gracefully handles containers that
     63              * may not implement all methods.
     64              *
     65              * @param object              $container The dependency injection container
     66              * @param string              $interface The service interface or class name
     67              * @param callable(): ?object $factory   Factory function to create the service instance
     68              */
     69             private function registerService(object $container, string $interface, callable $factory): void
     70             {
     71                 // Try PSR-11 Container interface methods
+    72     8x          if (method_exists($container, 'set')) {
+    73     5x              $container->set($interface, $factory);
     74
+    75     5x              return;
     76                 }
     77
     78                 // Try common DI container methods
+    79     3x          if (method_exists($container, 'bind')) {
+    80     1x              $container->bind($interface, $factory);
     81
+    82     1x              return;
     83                 }
     84
+    85     3x          if (method_exists($container, 'singleton')) {
+    86     1x              $container->singleton($interface, $factory);
     87
+    88     1x              return;
     89                 }
     90
+    91     3x          if (method_exists($container, 'register')) {
+    92     1x              $container->register($interface, $factory);
     93
+    94     1x              return;
     95                 }
     96
     97                 // For containers that support array access
+    98     2x          if ($container instanceof ArrayAccess) {
+    99     1x              $container[$interface] = $factory;
    100
+   101     1x              return;
    102                 }
    103
    104                 // If no supported method is found, silently skip registration
    105                 // This allows the service provider to be loaded without breaking
    106                 // in environments that don't support automatic registration
    107             }
    108         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
