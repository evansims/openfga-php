# ConfigurationResponseInterface

A store&#039;s AuthZEN configuration: the Policy Decision Point and the endpoints it serves. OpenFGA returns absolute URLs for the store you asked about, ready to hand to an AuthZEN client or gateway. The policy decision point and the access evaluation endpoint are always present; the other endpoints are present when the server advertises them.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getAccessEvaluationEndpoint()`](#getaccessevaluationendpoint)
  - [`getAccessEvaluationsEndpoint()`](#getaccessevaluationsendpoint)
  - [`getCapabilities()`](#getcapabilities)
  - [`getPolicyDecisionPoint()`](#getpolicydecisionpoint)
  - [`getSearchActionEndpoint()`](#getsearchactionendpoint)
  - [`getSearchResourceEndpoint()`](#getsearchresourceendpoint)
  - [`getSearchSubjectEndpoint()`](#getsearchsubjectendpoint)
  - [`getSignedMetadata()`](#getsignedmetadata)

</details>

## Namespace

`OpenFGA\AuthZen\Responses`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php)

## Implements

- [`ResponseInterface`](../../Responses/ResponseInterface.md)

## Related Classes

- [ConfigurationResponse](../../AuthZen/Responses/ConfigurationResponse.md) (implementation)
- [ConfigurationRequestInterface](../../AuthZen/Requests/ConfigurationRequestInterface.md) (request)

## Methods

### getAccessEvaluationEndpoint

```php
public function getAccessEvaluationEndpoint(): string

```

Get the URL of the access evaluation endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L41)

#### Returns

`string`

```php
The URL, for example
`https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV/access/v1/evaluation`

```

### getAccessEvaluationsEndpoint

```php
public function getAccessEvaluationsEndpoint(): string|null

```

Get the URL of the batch evaluations endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L50)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getCapabilities

```php
public function getCapabilities(): list<string>

```

Get the capabilities the server supports.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L59)

#### Returns

`list&lt;`string`&gt;` — The capabilities as URNs, empty when the server lists none

### getPolicyDecisionPoint

```php
public function getPolicyDecisionPoint(): string

```

Get the identifier of the Policy Decision Point.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L69)

#### Returns

`string`

```php
The PDP identifier, an HTTPS URL such as
`https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV`

```

### getSearchActionEndpoint

```php
public function getSearchActionEndpoint(): string|null

```

Get the URL of the action search endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L78)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getSearchResourceEndpoint

```php
public function getSearchResourceEndpoint(): string|null

```

Get the URL of the resource search endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L87)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getSearchSubjectEndpoint

```php
public function getSearchSubjectEndpoint(): string|null

```

Get the URL of the subject search endpoint.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L96)

#### Returns

`string` &#124; `null` — The URL, or null when the server does not advertise one

### getSignedMetadata

```php
public function getSignedMetadata(): string|null

```

Get the signed metadata the server published.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Responses/ConfigurationResponseInterface.php#L105)

#### Returns

`string` &#124; `null` — The signed metadata JWT, or null when the server publishes none
