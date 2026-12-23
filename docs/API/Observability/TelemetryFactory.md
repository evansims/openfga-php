# TelemetryFactory

Factory for creating telemetry providers with OpenTelemetry integration.

This factory provides convenient methods for setting up observability with the OpenFGA SDK. It handles the conditional creation of OpenTelemetry providers when the dependencies are available, and falls back to null when they are not.

The factory follows the principle of graceful degradation, ensuring that the SDK remains functional even when OpenTelemetry is not installed or configured in the host application.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Methods](#methods)
  - [`create()`](#create)
  - [`createWithCustomProviders()`](#createwithcustomproviders)

</details>

## Namespace

`OpenFGA\Observability`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryFactory.php)

## Methods

### create

```php
public static function create(
    string $serviceName = 'openfga-php-sdk',
    string $serviceVersion = '1.0.0',
): TelemetryInterface|null
```

Create a telemetry provider using OpenTelemetry if available.

Attempts to create an OpenTelemetry-based telemetry provider using the global tracer and meter providers. If OpenTelemetry classes are not available or not configured, returns null.

This method uses class_exists checks to determine availability rather than try-catch blocks, providing better performance when OpenTelemetry is not installed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryFactory.php#L41)

#### Parameters

| Name              | Type     | Description                                      |
| ----------------- | -------- | ------------------------------------------------ |
| `$serviceName`    | `string` | The service name for telemetry identification    |
| `$serviceVersion` | `string` | The service version for telemetry identification |

#### Returns

[`TelemetryInterface`](TelemetryInterface.md) &#124; `null` — A telemetry provider instance

### createWithCustomProviders

```php
public static function createWithCustomProviders(TracerInterface $tracer, MeterInterface $meter): TelemetryInterface
```

Create a telemetry provider with custom OpenTelemetry instances.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryFactory.php#L72)

#### Parameters

| Name      | Type                                       | Description                       |
| --------- | ------------------------------------------ | --------------------------------- |
| `$tracer` | `OpenTelemetry\API\Trace\TracerInterface`  | The OpenTelemetry tracer instance |
| `$meter`  | `OpenTelemetry\API\Metrics\MeterInterface` | The OpenTelemetry meter instance  |

#### Returns

[`TelemetryInterface`](TelemetryInterface.md) — A telemetry provider instance
