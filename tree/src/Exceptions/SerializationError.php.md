[evansims/openfga-php](../../../README.md) / [src](../README.md) / [Exceptions](README.md) / `SerializationError.php`

# `src/Exceptions/SerializationError.php`

**100.0%** of lines covered: 19 of 19.

[View on GitHub](https://github.com/evansims/openfga-php/blob/47f619851a81dd98518e4abc1a22f4f1133487a9/src/Exceptions/SerializationError.php) at `47f6198`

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
     13          * Serialization error types for the OpenFGA SDK.
     14          *
     15          * Defines specific serialization and data processing failures that can occur
     16          * when converting between different data formats (JSON, objects, etc.) or
     17          * when validating data structures. Each case provides a factory method
     18          * to create the corresponding SerializationException.
     19          *
     20          * Serialization errors typically occur during data transformation between
     21          * JSON and PHP objects, schema validation, or when processing API responses.
     22          * These errors often indicate data format mismatches, missing required fields,
     23          * or type conversion failures that prevent proper object construction.
     24          *
     25          * @see https://openfga.dev/docs/getting-started/setup-openfga OpenFGA Setup Guide
     26          * @see SerializationException Concrete exception implementation
     27          */
     28         enum SerializationError: string
     29         {
     30             use ExceptionLocationTrait;
     31
     32             case CouldNotAddItemsToCollection = 'could_not_add_items_to_collection';
     33
     34             case EmptyCollection = 'empty_collection';
     35
     36             case InvalidItemType = 'invalid_item_type';
     37
     38             case MissingRequiredConstructorParameter = 'missing_required_constructor_parameter';
     39
     40             case Response = 'response';
     41
     42             case UndefinedItemType = 'undefined_item_type';
     43
     44             /**
     45              * Create a new SerializationException for this error type.
     46              *
     47              * Factory method that creates a SerializationException instance with the
     48              * current error type and provided context information. This provides a
     49              * convenient way to generate typed exceptions with proper error categorization
     50              * and rich debugging context for OpenFGA serialization failures.
     51              *
     52              * The exception will automatically capture the correct file and line location
     53              * where this method was called (typically where `throw` occurs), ensuring
     54              * debuggers show the actual throw location rather than this factory method.
     55              *
     56              * @param RequestInterface|null  $request  The PSR-7 HTTP request being processed when serialization failed, if applicable
     57              * @param ResponseInterface|null $response The PSR-7 HTTP response containing invalid data, if applicable
     58              * @param array<string, mixed>   $context  Additional context data including serialization details, data format information, and debugging data
     59              * @param Throwable|null         $prev     The previous throwable used for exception chaining, if any
     60              *
     61              * @throws InvalidArgumentException If message translation parameters are invalid
     62              * @throws ReflectionException      If location capture fails
     63              *
     64              * @return SerializationException The newly created SerializationException instance with comprehensive error context
     65              */
     66             public function exception(
     67                 ?RequestInterface $request = null,
     68                 ?ResponseInterface $response = null,
     69                 array $context = [],
     70                 ?Throwable $prev = null,
     71             ): SerializationException {
+    72   410x          $exception = new SerializationException($this, $request, $response, $context, $prev);
+    73   410x          self::captureThrowLocation($exception);
     74
+    75   410x          return $exception;
     76             }
     77
     78             /**
     79              * Check if this serialization error is related to collection operations.
     80              *
     81              * Useful for identifying errors that occur during collection manipulation
     82              * and providing appropriate error handling strategies.
     83              *
     84              * @return bool True if the error is collection-related, false otherwise
     85              */
     86             public function isCollectionError(): bool
     87             {
+    88     9x          return match ($this) {
+    89     9x              self::CouldNotAddItemsToCollection,
+    90     9x              self::EmptyCollection,
+    91     9x              self::InvalidItemType,
+    92     9x              self::UndefinedItemType => true,
+    93     9x              self::MissingRequiredConstructorParameter,
+    94     9x              self::Response => false,
+    95     9x          };
     96             }
     97
     98             /**
     99              * Check if this serialization error indicates a data type validation failure.
    100              *
    101              * Useful for distinguishing between validation errors and structural errors
    102              * during serialization processes.
    103              *
    104              * @return bool True if the error is type-related, false otherwise
    105              */
    106             public function isTypeValidationError(): bool
    107             {
+   108     9x          return match ($this) {
+   109     9x              self::InvalidItemType,
+   110     9x              self::UndefinedItemType,
+   111     9x              self::MissingRequiredConstructorParameter => true,
+   112     9x              self::CouldNotAddItemsToCollection,
+   113     9x              self::EmptyCollection,
+   114     9x              self::Response => false,
+   115     9x          };
    116             }
    117         }
```

<sub>Generated by [Coverlint](https://github.com/evansims/coverlint).</sub>
