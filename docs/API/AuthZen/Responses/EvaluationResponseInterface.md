# EvaluationResponseInterface

The answer to an AuthZEN access evaluation. Read `getDecision()` to learn whether the subject may perform the action on the resource, and `getContext()` for any details the server returned with it.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getContext()`](#getcontext)
  - [`getDecision()`](#getdecision)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php)

## Implements

- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [EvaluationResponse](../../AuthZen/Responses/EvaluationResponse.md) (implementation)
- [EvaluationRequestInterface](../../AuthZen/Requests/EvaluationRequestInterface.md) (request)

## Methods

### getContext

```php
public function getContext(): array<string, mixed>|null

```

Get the details the server returned with the decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php#L40)

#### Returns

`array&lt;`string`, `mixed`&gt;` &#124; `null`

```php
The context, for example `[&#039;id&#039; =&gt; &#039;evaluation-1&#039;]`, or null when none was
returned

```

### getDecision

```php
public function getDecision(): bool

```

Get whether the subject may perform the action on the resource. A response without a decision reads as a denial.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/EvaluationResponseInterface.php#L51)

#### Returns

`bool` — True when access is permitted, false when it is denied
