# Client

OpenFGA Client implementation for relationship-based access control operations.

This client provides a complete implementation of the OpenFGA API, supporting all core operations including store management, authorization model configuration, relationship tuple operations, and authorization checks. The client uses PSR-7, PSR-17 and PSR-18 HTTP standards and implements the Result pattern for error handling.

The client supports multiple authentication methods including OAuth 2.0 Client Credentials flow and pre-shared key authentication, with automatic token management and retry capabilities for reliable operation.

A client cannot be serialized or unserialized: both always throw a LogicException, so its credentials never end up in a queue, a cache or a session. Build it where you use it.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`authZen()`](#authzen)
  - [`batchCheck()`](#batchcheck)
  - [`check()`](#check)
  - [`createAuthorizationModel()`](#createauthorizationmodel)
  - [`createStore()`](#createstore)
  - [`deleteStore()`](#deletestore)
  - [`dsl()`](#dsl)
  - [`executeAssertions()`](#executeassertions)
  - [`expand()`](#expand)
  - [`getAssertionStatistics()`](#getassertionstatistics)
  - [`getAuthorizationModel()`](#getauthorizationmodel)
  - [`getLanguage()`](#getlanguage)
  - [`getLanguageEnum()`](#getlanguageenum)
  - [`getLastRequest()`](#getlastrequest)
  - [`getLastResponse()`](#getlastresponse)
  - [`getStore()`](#getstore)
  - [`getTupleStatistics()`](#gettuplestatistics)
  - [`listAuthorizationModels()`](#listauthorizationmodels)
  - [`listObjects()`](#listobjects)
  - [`listStores()`](#liststores)
  - [`listTupleChanges()`](#listtuplechanges)
  - [`listUsers()`](#listusers)
  - [`readAssertions()`](#readassertions)
  - [`readTuples()`](#readtuples)
  - [`streamedListObjects()`](#streamedlistobjects)
  - [`tupleExists()`](#tupleexists)
  - [`writeAssertions()`](#writeassertions)
  - [`writeTuples()`](#writetuples)

</details>

## Namespace

`OpenFGA`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Client.php)

## Implements

- [`ClientInterface`](ClientInterface.md)

## Related Classes

- [ClientInterface](ClientInterface.md) (interface)

## Constants

| Name      | Value   | Description                         |
| --------- | ------- | ----------------------------------- |
| `VERSION` | `1.9.0` | The version of the OpenFGA PHP SDK. |

## Methods

### Constructor

```php
public function __construct(
    string $url,
    AuthenticationInterface|null $authentication = null,
    Language $language = OpenFGA\Language::English,
    int<0, max>|null $httpMaxRetries = 3,
    Psr\Http\Client\ClientInterface|null $httpClient = null,
    ResponseFactoryInterface|null $httpResponseFactory = null,
    StreamFactoryInterface|null $httpStreamFactory = null,
    RequestFactoryInterface|null $httpRequestFactory = null,
    TelemetryInterface|null $telemetry = null,
    RetryStrategyInterface|null $retryStrategy = null,
    EventDispatcherInterface|null $eventDispatcher = null,
    AuthenticationServiceInterface|null $authenticationService = null,
    AuthorizationServiceInterface|null $authorizationService = null,
    HttpServiceInterface|null $httpService = null,
    SchemaValidatorInterface|null $schemaValidator = null,
    StoreRepositoryInterface|null $storeRepository = null,
    StoreServiceInterface|null $storeService = null,
    TelemetryEventListenerInterface|null $telemetryListener = null,
    TelemetryServiceInterface|null $telemetryService = null,
    TupleFilterServiceInterface|null $tupleFilterService = null,
    TupleRepositoryInterface|null $tupleRepository = null,
    int $httpMaxResponseBytes = 16777216,
    float|null $httpMaxRetryAfterWait = 90.0,
)
```

Create a new OpenFGA client instance.

Only the URL is required. Most applications also set the authentication, and leave the services, repositories and validator null, so the client creates its own on first use.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L222)

#### Parameters

| Name                     | Type                                                                                                | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| ------------------------ | --------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$url`                   | `string`                                                                                            | The base URL of the OpenFGA API, for example 'http://localhost:8080'                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| `$authentication`        | [`AuthenticationInterface`](Authentication/AuthenticationInterface.md) &#124; `null`                | How to sign in to the API, for example with a TokenAuthentication; null, the default, sends no credentials                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| `$language`              | [`Language`](Language.md)                                                                           | The language of the SDK's own messages, such as those of exceptions; defaults to English                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| `$httpMaxRetries`        | `int`&lt;`0`, `max`&gt; &#124; `null`                                                               | Number of times one request may be sent again before giving up, from 0 to 15; defaults to 3 (even when null is passed), and 0 turns every retry off, except the one resend after a 401 with a new client credentials token, which is not counted here. A request refused with 429 is sent again, and one that is safe to repeat, such as a check or a listing, also after 408, 422, 502, 503 or 504 and after a transport error. Transport and response retries share this budget. Each response retry waits as long as a readable Retry-After asks, or else as the retry strategy's getRetryDelay() says, up to 30 seconds. createStore(), createAuthorizationModel() and a transactional writeTuples() are sent again only after a 429, because the server may already have applied them. A non-transactional writeTuples() sends each chunk once here and retries it itself after a 409, 429 or 5xx, up to its own maxRetries. |
| `$httpClient`            | `Psr\Http\Client\ClientInterface` &#124; `null`                                                     | The PSR-18 HTTP client that sends requests; null, the default, uses the first one discovery finds among your installed packages                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| `$httpResponseFactory`   | `Psr\Http\Message\ResponseFactoryInterface` &#124; `null`                                           | The PSR-17 factory for responses, which only code that asks the request manager for it uses: the client creates no response itself; null, the default, uses the first one discovery finds                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| `$httpStreamFactory`     | `Psr\Http\Message\StreamFactoryInterface` &#124; `null`                                             | The PSR-17 factory for request and response bodies; null, the default, uses the first one discovery finds                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| `$httpRequestFactory`    | `Psr\Http\Message\RequestFactoryInterface` &#124; `null`                                            | The PSR-17 factory for requests; null, the default, uses the first one discovery finds                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| `$telemetry`             | [`TelemetryInterface`](Observability/TelemetryInterface.md) &#124; `null`                           | The provider that records operations, requests and retries, for example an OpenTelemetryProvider; null, the default, records nothing                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| `$retryStrategy`         | [`RetryStrategyInterface`](Network/RetryStrategyInterface.md) &#124; `null`                         | Runs a request again after a transport error, and says how long to wait before a retry when the server names no time; defaults to exponential backoff                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| `$eventDispatcher`       | [`EventDispatcherInterface`](Events/EventDispatcherInterface.md) &#124; `null`                      | The dispatcher your listeners are registered on, which receives the client's request and operation events; defaults to a new one with no listeners                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| `$authenticationService` | [`AuthenticationServiceInterface`](Services/AuthenticationServiceInterface.md) &#124; `null`        | Replaces the service that authorizes requests, and with it the authentication option                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| `$authorizationService`  | [`AuthorizationServiceInterface`](Services/AuthorizationServiceInterface.md) &#124; `null`          | Replaces the service behind checks, expansions and the listing of objects and users                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| `$httpService`           | [`HttpServiceInterface`](Services/HttpServiceInterface.md) &#124; `null`                            | Replaces the service that sends requests, and with it the authentication, retry strategy, authentication service and every option whose name starts with http; the URL is still validated, but your service decides where requests go                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| `$schemaValidator`       | [`SchemaValidatorInterface`](Schemas/SchemaValidatorInterface.md) &#124; `null`                     | Replaces the validator that reads stores, models, tuples, assertions and AuthZEN answers from responses, and models from dsl(); checks, expansions and the listing of objects and users use one of their own                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| `$storeRepository`       | [`StoreRepositoryInterface`](Repositories/StoreRepositoryInterface.md) &#124; `null`                | Replaces the repository the default store service reads and writes stores with                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| `$storeService`          | [`StoreServiceInterface`](Services/StoreServiceInterface.md) &#124; `null`                          | Replaces the service behind the store calls, and with it the store repository                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| `$telemetryListener`     | [`TelemetryEventListenerInterface`](Observability/TelemetryEventListenerInterface.md) &#124; `null` | Replaces the listener that turns the client's events into telemetry; the default one records them with the telemetry provider                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| `$telemetryService`      | [`TelemetryServiceInterface`](Services/TelemetryServiceInterface.md) &#124; `null`                  | Replaces the service that records each call as an operation and dispatches its events                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| `$tupleFilterService`    | [`TupleFilterServiceInterface`](Services/TupleFilterServiceInterface.md) &#124; `null`              | Replaces the filter that drops duplicate writes and deletes before they are sent                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| `$tupleRepository`       | [`TupleRepositoryInterface`](Repositories/TupleRepositoryInterface.md) &#124; `null`                | Replaces the repository that reads and writes tuples, and with it the tuple filter service                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| `$httpMaxResponseBytes`  | `int`                                                                                               | Largest response body to read, in bytes (for example 4_194_304); a larger body fails the call (default 16 MiB). A value below 1 is treated as 1. Operations whose answers are always small (check(), writeTuples(), writeAssertions(), createStore(), getStore(), deleteStore(), createAuthorizationModel() and a single AuthZEN evaluation) read at most 1 MiB, or this limit when it is lower. A streamed list of objects is read line by line instead, each line up to 1 MiB.                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| `$httpMaxRetryAfterWait` | `float` &#124; `null`                                                                               | The most seconds one request may spend waiting on Retry-After or backoff before resending a refused response (429, or 408, 422, 502, 503 or 504 for one that is safe to repeat), for example 2.0. A wait that would go past it ends retrying and returns the refused response's failure. An API request and the token requests made for it share the limit; each further API request of an SDK call has its own. The default is 90 seconds. Null sets no limit beyond httpMaxRetries and the 30-second cap on each wait; 0 turns off response retries.                                                                                                                                                                                                                                                                                                                                                                            |

#### Throws

- [`ConfigurationException`](Exceptions/ConfigurationException.md) — If the URL is empty, is not an http or https URL with a host, or it carries user info, a query, a fragment, whitespace or a control character
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### authZen

```php
public function authZen(): OpenFGA\AuthZen\AuthZenInterface
```

Get the client's AuthZEN calls: evaluations, searches and the PDP configuration in the OpenID AuthZEN shape.

Use it when a gateway or service already speaks AuthZEN, or to search for the subjects, resources or actions an access question allows. Its calls share this client's HTTP service, authentication, retries and language, and `getLastRequest()` reports their requests as for any other call. The AuthZEN endpoints must be enabled on the OpenFGA server.

**Checking access the AuthZEN way:**

```php
$allowed = $client->authZen()->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getDecision();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L344)

#### Returns

[`AuthZenInterface`](AuthZen/AuthZenInterface.md) — A new AuthZEN client on each call, holding no state of its own

### batchCheck

```php
public function batchCheck(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model,
    OpenFGA\Models\Collections\BatchCheckItemsInterface $checks,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Performs multiple authorization checks in a single batch request.

This method allows checking multiple user-object relationships simultaneously for better performance when multiple authorization decisions are needed. Each check in the batch has a correlation ID to map results back to the original requests. The server accepts at most 50 checks per request by default.

An empty collection returns a Failure and sends nothing. The server refuses a batch that uses one correlation ID twice.

The batch check operation supports the same features as individual checks: contextual tuples, custom contexts, and detailed error information for each check.

**Batch checking multiple permissions efficiently:**

```php
$checks = new BatchCheckItems([
    new BatchCheckItem(
        tupleKey: new TupleKey('user:anne', 'viewer', 'document:budget'),
        correlationId: 'check-anne-viewer'
    ),
    new BatchCheckItem(
        tupleKey: new TupleKey('user:bob', 'editor', 'document:budget'),
        correlationId: 'check-bob-editor'
    ),
    new BatchCheckItem(
        tupleKey: new TupleKey('user:charlie', 'owner', 'document:roadmap'),
        correlationId: 'check-charlie-owner'
    ),
]);

$result = $client->batchCheck(
    store: 'store-id',
    model: 'model-id',
    checks: $checks
);

if ($result->succeeded()) {
    $responses = $result->unwrap()->getResult();
    foreach ($responses as $correlationId => $response) {
        $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
        echo $id . ': ' . ($response->getAllowed() ? 'ALLOWED' : 'DENIED') . "\n";
    }
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L359)

#### Parameters

| Name           | Type                                                                                                 | Description                                                                                                                |
| -------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `$store`       | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to check against                                                                                                 |
| `$model`       | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model                                                       |
| `$checks`      | [`BatchCheckItemsInterface`](Models/Collections/BatchCheckItemsInterface.md)                         | The batch check items; each item's tuple is sent without its condition, so put the values a condition needs in its context |
| `$consistency` | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level for every check in the batch, for example Consistency::HIGHER_CONSISTENCY           |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains BatchCheckResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### check

```php
public function check(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model,
    OpenFGA\Models\TupleKeyInterface $tuple,
    ?bool $trace = null,
    ?object $context = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Checks if a user has a specific relationship with an object.

Performs an authorization check to determine if a user has a particular relationship with an object based on the configured authorization model. This is the core operation for making authorization decisions in OpenFGA.

**Basic permission check:**

```php
$result = $client->check(
    store: 'store-id',
    model: 'model-id',
    tuple: new TupleKey('user:anne', 'reader', 'document:budget')
);

if ($result->succeeded()) {
    $allowed = $result->unwrap()->getAllowed();
    if ($allowed) {
        // User has permission
    }
}
```

**Check with contextual tuples:**

```php
$contextualTuples = new TupleKeys([
    new TupleKey('user:anne', 'member', 'team:finance')
]);

$result = $client->check(
    store: 'store-id',
    model: 'model-id',
    tuple: new TupleKey('user:anne', 'reader', 'document:budget'),
    contextualTuples: $contextualTuples
);
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L383)

#### Parameters

| Name                | Type                                                                                                 | Description                                                                               |
| ------------------- | ---------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to check against                                                                |
| `$model`            | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model                      |
| `$tuple`            | [`TupleKeyInterface`](Models/TupleKeyInterface.md)                                                   | The relationship to check; a condition on it is not sent, so put its values in `$context` |
| `$trace`            | `bool` &#124; `null`                                                                                 | Whether to include a trace in the response                                                |
| `$context`          | `object` &#124; `null`                                                                               | Additional context for the check                                                          |
| `$contextualTuples` | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                                               |
| `$consistency`      | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                                                    |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains CheckResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### createAuthorizationModel

```php
public function createAuthorizationModel(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\Collections\TypeDefinitionsInterface $typeDefinitions,
    ?OpenFGA\Models\Collections\ConditionsInterface $conditions = null,
    OpenFGA\Models\Enums\SchemaVersion $schemaVersion = OpenFGA\Models\Enums\SchemaVersion::V1_1,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Creates a new authorization model with the given type definitions and conditions.

Authorization models define the permission structure for your application, including object types, relationships, and how permissions are computed. Models are immutable once created and identified by a unique ID.

**Creating a document authorization model with DSL (recommended):**

```php
// Using DSL is usually easier than manually building type definitions
$dsl = '
    model
      schema 1.1

    type user

    type document
      relations
        define owner: [user]
        define editor: [user] or owner
        define viewer: [user] or editor
';

$authModel = $client->dsl($dsl)->unwrap();
$result = $client->createAuthorizationModel(
    store: 'store-id',
    typeDefinitions: $authModel->getTypeDefinitions()
);

if ($result->succeeded()) {
    $modelId = $result->unwrap()->getModel();
    echo "Created model: {$modelId}";
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L421)

#### Parameters

| Name               | Type                                                                             | Description                              |
| ------------------ | -------------------------------------------------------------------------------- | ---------------------------------------- |
| `$store`           | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                     | The store to create the model in         |
| `$typeDefinitions` | [`TypeDefinitionsInterface`](Models/Collections/TypeDefinitionsInterface.md)     | The type definitions for the model       |
| `$conditions`      | [`ConditionsInterface`](Models/Collections/ConditionsInterface.md) &#124; `null` | The conditions for the model             |
| `$schemaVersion`   | [`SchemaVersion`](Models/Enums/SchemaVersion.md)                                 | The schema version to use (default: 1.1) |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains CreateAuthorizationModelResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### createStore

```php
public function createStore(string $name): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Creates a new store with the given name.

Stores provide data isolation for different applications or environments. Each store maintains its own authorization models, relationship tuples, and provides complete separation from other stores.

Whitespace around the name is removed. A name that is then empty, or longer than 256 characters, returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L446)

#### Parameters

| Name    | Type     | Description                                      |
| ------- | -------- | ------------------------------------------------ |
| `$name` | `string` | The name for the new store, up to 256 characters |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains the new StoreInterface, Failure contains Throwable

#### Throws

- `Throwable`

### deleteStore

```php
public function deleteStore(
    OpenFGA\Models\StoreInterface|string $store,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Deletes a store.

It reads the store first, so a store that does not exist returns a Failure that names its ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L464)

#### Parameters

| Name     | Type                                                         | Description         |
| -------- | ------------------------------------------------------------ | ------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to delete |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains null, Failure contains Throwable

#### Throws

- `Throwable`

### dsl

```php
public function dsl(string $dsl): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Parses a DSL string and returns an AuthorizationModel.

The Domain Specific Language (DSL) provides a human-readable way to define authorization models using intuitive syntax for relationships and permissions. This method converts DSL text into a structured authorization model object.

DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected.

**Parse a complete authorization model from DSL:**

```php
$dsl = '
    model
      schema 1.1

    type user

    type organization
      relations
        define member: [user]

    type document
      relations
        define owner: [user]
        define editor: [user, organization#member] or owner
        define viewer: [user, organization#member] or editor
';

$result = $client->dsl($dsl);

if ($result->succeeded()) {
    $authModel = $result->unwrap();
    echo "Parsed model with " . count($authModel->getTypeDefinitions()) . " types";
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L483)

#### Parameters

| Name   | Type     | Description             |
| ------ | -------- | ----------------------- |
| `$dsl` | `string` | The DSL string to parse |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains AuthorizationModelInterface, Failure contains Throwable, a SerializationException when the DSL syntax is invalid

#### Throws

- `Throwable`

### executeAssertions

```php
public function executeAssertions(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string $model,
    ?OpenFGA\Models\Collections\AssertionsInterface $assertions = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Runs assertions against an authorization model and reports which ones hold.

Use it to test a model before you rely on it, for example in a deployment pipeline. Without `$assertions` it reads the assertions stored for the model, with one request, and runs those, so one call tests a model. Each assertion is checked with its contextual tuples and context, in batch checks of at most 50 assertions per request, so 120 assertions cost three requests.

The Success holds an array with `total`, `passed`, `failed`, `success_rate` (the percentage that passed, rounded to two decimals) and `results`, keyed `assertion_0`, `assertion_1` and so on in the order of the assertions. Each result holds `assertion`, `expected`, `actual` (the server's answer, or null when it gave none), `passed` and `error`: the server's message when it could not check that assertion (its error as JSON when it gave no message), a note that the server returned no result for that assertion, or null. The server's text is cut to 8 KiB and its control characters are escaped, so a line break reads `%0A`. An assertion passes only when it has no error and `actual` equals `expected`. Test `failed === 0` to know that every assertion passed: `success_rate` is rounded, so a large suite can read 100.0 while one failed.

An empty store ID returns a Failure and sends nothing. An empty `$assertions` collection, and a model with no stored assertions when `$assertions` is null, are each a ClientError::Validation Failure with its own message, and send no check. A failed read of the stored assertions, or a failed batch check, is returned as it is.

**Fail a deployment pipeline when a stored assertion fails:**

```php
$report = $client->executeAssertions(store: $storeId, model: $modelId)->unwrap();

foreach ($report['results'] as $result) {
    if (! $result['passed']) {
        $key = $result['assertion']->getTupleKey();

        echo "Failed: {$key->getUser()} {$key->getRelation()} {$key->getObject()}\n";
    }
}

if (0 !== $report['failed']) {
    exit(1);
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L505)

#### Parameters

| Name          | Type                                                                                   | Description                                                             |
| ------------- | -------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| `$store`      | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store to check against, or its ID                                   |
| `$model`      | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model to test, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |
| `$assertions` | [`AssertionsInterface`](Models/Collections/AssertionsInterface.md) &#124; `null`       | The assertions to run, or null to run the ones stored for the model     |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with the counts and each assertion's result, or Failure with error details

#### Throws

- `Throwable`

### expand

```php
public function expand(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\TupleKeyInterface $tuple,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Expands a relationship on an object into the tree of usersets that grant it.

Use it to see why a relationship holds: the tree has the users and usersets written directly on the object, and the relations the model computes it from. It goes one level deep. A userset such as 'group:finance#member' and a computed relation are named, not resolved, so expand them in turn, or use listUsers() for the users themselves.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L528)

#### Parameters

| Name                | Type                                                                                                 | Description                                                          |
| ------------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store containing the tuple                                       |
| `$tuple`            | [`TupleKeyInterface`](Models/TupleKeyInterface.md)                                                   | The tuple to expand; only its relation and object are sent           |
| `$model`            | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$contextualTuples` | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ExpandResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### getAssertionStatistics

```php
public function getAssertionStatistics(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string $model,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Reports which types and relations a model's stored assertions cover.

Use it to find the parts of an authorization model your assertions never test. It reads the assertions stored for the model and lists the object types and relations they check, without running them; use executeAssertions() to see whether they pass.

The Success holds an array with `total_assertions`, `store_id`, `model_id`, `last_updated` and `coverage_metrics`. `coverage_metrics` holds `types_covered` (such as `document`) and `relations_covered` (each `<type>#<relation>`, such as `document#viewer`), both sorted and listed once, and `coverage_percentage`: the share of the relations the model defines that the assertions check, rounded to two decimals, or 0.0 for a model that defines none. `coverage_percentage` costs a second request, to read the model. `last_updated` is always null, because OpenFGA does not report when assertions were written.

A model with no stored assertions reports `total_assertions` 0 and empty lists. An empty store ID returns a Failure and sends nothing. A failed read of the assertions or of the model is returned as it is.

**Report how much of a model its assertions cover:**

```php
$statistics = $client->getAssertionStatistics(store: $storeId, model: $modelId)->unwrap();
$metrics = $statistics['coverage_metrics'];

echo "{$statistics['total_assertions']} assertions cover {$metrics['coverage_percentage']}% of the model\n";
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L560)

#### Parameters

| Name     | Type                                                                                   | Description                                                                                 |
| -------- | -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store the model belongs to, or its ID                                                   |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model whose assertions to analyze, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with the coverage statistics, or Failure with error details

#### Throws

- `Throwable`

### getAuthorizationModel

```php
public function getAuthorizationModel(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string $model,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Retrieves an authorization model by ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L582)

#### Parameters

| Name     | Type                                                                                   | Description                    |
| -------- | -------------------------------------------------------------------------------------- | ------------------------------ |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store containing the model |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model to retrieve          |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains GetAuthorizationModelResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### getLanguage

```php
public function getLanguage(): string
```

Get the configured language for i18n translations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L602)

#### Returns

`string` — The configured language code

### getLanguageEnum

```php
public function getLanguageEnum(): Language
```

Get the configured language enum for type-safe access.

Returns the Language enum representing the currently configured language, providing access to language metadata and type-safe operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L615)

#### Returns

[`Language`](Language.md) — The configured language enum

### getLastRequest

```php
public function getLastRequest(): ?Psr\Http\Message\RequestInterface
```

Retrieves the HTTP request the most recent call on the client sent.

After a call that sent several requests, such as a non-transactional writeTuples() in chunks, this is the last of them. After a call that sent nothing, such as one with rejected arguments, one whose authentication failed, or dsl(), this is null; it never describes an earlier call. The returned request shows `[redacted]` in place of credential headers, so it is for inspection and not for sending again. A token request to an identity provider is never recorded here.

With an HTTP service of your own, passed to the constructor as `httpService`, this and getLastResponse() rely on that service returning the same request instance from its getLastRequest() until it sends another request. Before the client's first call, both return what that service already holds.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L626)

#### Returns

`Psr\Http\Message\RequestInterface` &#124; `null` — The last request the most recent call sent, or null if it sent none

#### Throws

- `LogicException` — If HTTP service is not available

### getLastResponse

```php
public function getLastResponse(): ?Psr\Http\Message\ResponseInterface
```

Retrieves the HTTP response to the last request the most recent call on the client sent.

This is the response to the request that getLastRequest() returns, so after a call that sent several requests it answers the last of them. A response with an error status, or with a body over the size limit, is still recorded. When that request got no response, for example because the connection failed, this is null. After a call that sent nothing, such as one with rejected arguments, one whose authentication failed, or dsl(), both getLastRequest() and getLastResponse() are null; they never describe an earlier call. A token request to an identity provider, and its response, are never recorded here. With an HTTP service of your own, see getLastRequest() for what this relies on.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L639)

#### Returns

`Psr\Http\Message\ResponseInterface` &#124; `null` — The response to the last request the most recent call sent, or null if there is none

#### Throws

- `LogicException` — If HTTP service is not available

### getStore

```php
public function getStore(
    OpenFGA\Models\StoreInterface|string $store,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Retrieves store details by ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L654)

#### Parameters

| Name     | Type                                                         | Description           |
| -------- | ------------------------------------------------------------ | --------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to retrieve |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains GetStoreResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### getTupleStatistics

```php
public function getTupleStatistics(
    OpenFGA\Models\StoreInterface|string $store,
    ?int $maxItems = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Counts a store's tuples by object type, relation and user type.

Use it to see what a store holds at a glance, such as how many documents have readers or how many grants go to organization members rather than to individual users. It reads every tuple in the store, 100 a page, so a large store costs one request per 100 tuples; pass `$maxItems` to stop after that many tuples.

The array holds `total_tuples`, and three maps of counts sorted by key: `types` by object type, `relations` by `<object type>#<relation>` and `users` by user type. A type is the text before the first ':', so 'organization:acme#member' counts as 'organization'. `complete` is true when the counts cover the whole store, and false when `$maxItems` stopped the scan first or is below 1. A page that fails fails the whole call. An empty store ID returns a Failure and sends nothing.

**Count a store's tuples, stopping after 1000:**

```php
$statistics = $client->getTupleStatistics(store: $storeId, maxItems: 1000)->unwrap();

$documents = $statistics['types']['document'] ?? 0;

echo "{$statistics['total_tuples']} tuples, {$documents} on documents\n";

if (! $statistics['complete']) {
    echo "Stopped after 1000 tuples\n";
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L673)

#### Parameters

| Name        | Type                                                         | Description                                                              |
| ----------- | ------------------------------------------------------------ | ------------------------------------------------------------------------ |
| `$store`    | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to count, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |
| `$maxItems` | `int` &#124; `null`                                          | The most tuples to read (for example 1000), or null for all              |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with the statistics array, or Failure with error details

#### Throws

- `Throwable`

### listAuthorizationModels

```php
public function listAuthorizationModels(
    OpenFGA\Models\StoreInterface|string $store,
    ?string $continuationToken = null,
    ?int $pageSize = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists authorization models in a store with pagination.

Each call returns one page, newest model first. A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server. An empty store ID returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L693)

#### Parameters

| Name                 | Type                                                         | Description                                      |
| -------------------- | ------------------------------------------------------------ | ------------------------------------------------ |
| `$store`             | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to list models from                    |
| `$continuationToken` | `string` &#124; `null`                                       | Token for pagination                             |
| `$pageSize`          | `int` &#124; `null`                                          | Maximum number of models per page, from 1 to 100 |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListAuthorizationModelsResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### listObjects

```php
public function listObjects(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model,
    string $type,
    string $relation,
    string $user,
    ?object $context = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists objects that have a specific relationship with a user.

The server returns at most 1,000 objects by default, with nothing to say that it left some out. Use streamedListObjects() when there can be more.

**List all documents a user can view:**

```php
$result = $client->listObjects(
    store: 'store-id',
    model: 'model-id',
    type: 'document',
    relation: 'viewer',
    user: 'user:anne'
);

if ($result->succeeded()) {
    $objects = $result->unwrap()->getObjects();
    echo "Anne can view " . count($objects) . " documents:\n";
    foreach ($objects as $object) {
        echo "- {$object}\n";
    }
}
```

**List objects with contextual evaluation:**

```php
// Check what documents anne can edit, considering her team membership
$contextualTuples = new TupleKeys([
    new TupleKey('user:anne', 'member', 'team:engineering')
]);

$result = $client->listObjects(
    store: 'store-id',
    model: 'model-id',
    type: 'document',
    relation: 'editor',
    user: 'user:anne',
    contextualTuples: $contextualTuples
);
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L716)

#### Parameters

| Name                | Type                                                                                                 | Description                                                          |
| ------------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to query                                                   |
| `$model`            | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$type`             | `string`                                                                                             | The type of objects to list                                          |
| `$relation`         | `string`                                                                                             | The relationship to check                                            |
| `$user`             | `string`                                                                                             | The user to check relationships for                                  |
| `$context`          | `object` &#124; `null`                                                                               | Additional context for evaluation                                    |
| `$contextualTuples` | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListObjectsResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### listStores

```php
public function listStores(
    ?string $continuationToken = null,
    ?int $pageSize = null,
    ?string $name = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists all stores with pagination.

Pass a name to find the stores with exactly that name instead of paging through every store.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L757)

#### Parameters

| Name                 | Type                         | Description                                                       |
| -------------------- | ---------------------------- | ----------------------------------------------------------------- |
| `$continuationToken` | `string` &#124; `null`       | Token for pagination                                              |
| `$pageSize`          | `positive-int` &#124; `null` | Maximum number of stores per page, from 1 to 100                  |
| `$name`              | `string` &#124; `null`       | Return only the stores with exactly this name, for example 'acme' |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListStoresResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### listTupleChanges

```php
public function listTupleChanges(
    OpenFGA\Models\StoreInterface|string $store,
    ?string $continuationToken = null,
    ?int $pageSize = null,
    ?string $type = null,
    ?DateTimeImmutable $startTime = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists changes to relationship tuples in a store.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L780)

#### Parameters

| Name                 | Type                                                         | Description                                            |
| -------------------- | ------------------------------------------------------------ | ------------------------------------------------------ |
| `$store`             | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to list changes for                          |
| `$continuationToken` | `string` &#124; `null`                                       | Token for pagination                                   |
| `$pageSize`          | `positive-int` &#124; `null`                                 | Maximum number of changes per page, from 1 to 100      |
| `$type`              | `string` &#124; `null`                                       | Filter changes by type                                 |
| `$startTime`         | `DateTimeImmutable` &#124; `null`                            | Only include changes at or after this time (inclusive) |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListTupleChangesResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### listUsers

```php
public function listUsers(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model,
    string $object,
    string $relation,
    OpenFGA\Models\Collections\UserTypeFiltersInterface $userFilters,
    ?object $context = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Lists users that have a specific relationship with an object.

The server returns at most 1,000 users by default, with nothing to say that it left some out.

**List all users who can view a document:**

```php
$userFilters = new UserTypeFilters([
    new UserTypeFilter('user') // Includes users who have access through a group
]);

$result = $client->listUsers(
    store: 'store-id',
    model: 'model-id',
    object: 'document:budget',
    relation: 'viewer',
    userFilters: $userFilters
);

if ($result->succeeded()) {
    $users = $result->unwrap()->getUsers();
    echo "Users who can view the budget document:\n";
    foreach ($users as $user) {
        echo "- {$user->getObject()}\n";
    }
}
```

**Find both users and groups with access, with one call per type:**

```php
$editors = [];

foreach ([new UserTypeFilter('user'), new UserTypeFilter('group', 'member')] as $filter) {
    $editors[$filter->getType()] = $client->listUsers(
        store: 'store-id',
        model: 'model-id',
        object: 'document:sensitive',
        relation: 'editor',
        userFilters: new UserTypeFilters([$filter])
    )->unwrap()->getUsers();
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L812)

#### Parameters

| Name                | Type                                                                                                 | Description                                                                         |
| ------------------- | ---------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to query                                                                  |
| `$model`            | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model                |
| `$object`           | `string`                                                                                             | The object to check relationships for                                               |
| `$relation`         | `string`                                                                                             | The relationship to check                                                           |
| `$userFilters`      | [`UserTypeFiltersInterface`](Models/Collections/UserTypeFiltersInterface.md)                         | The type of user to include; OpenFGA v1.23.1 accepts exactly one filter per request |
| `$context`          | `object` &#124; `null`                                                                               | Additional context for evaluation                                                   |
| `$contextualTuples` | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                                         |
| `$consistency`      | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                                              |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListUsersResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### readAssertions

```php
public function readAssertions(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string $model,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Retrieves assertions for an authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L853)

#### Parameters

| Name     | Type                                                                                   | Description                     |
| -------- | -------------------------------------------------------------------------------------- | ------------------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store containing the model  |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model to get assertions for |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ReadAssertionsResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### readTuples

```php
public function readTuples(
    OpenFGA\Models\StoreInterface|string $store,
    ?OpenFGA\Models\TupleKeyInterface $tuple = null,
    ?string $continuationToken = null,
    ?int $pageSize = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Reads relationship tuples from a store with optional filtering and pagination.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L874)

#### Parameters

| Name                 | Type                                                             | Description                                                                   |
| -------------------- | ---------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| `$store`             | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`     | The store to read from                                                        |
| `$tuple`             | [`TupleKeyInterface`](Models/TupleKeyInterface.md) &#124; `null` | Filter tuples by this key (return all if null); a condition on it is not sent |
| `$continuationToken` | `string` &#124; `null`                                           | Token for pagination                                                          |
| `$pageSize`          | `positive-int` &#124; `null`                                     | Maximum number of tuples per page, from 1 to 100                              |
| `$consistency`       | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`       | Override the default consistency level                                        |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ReadTuplesResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`

### streamedListObjects

```php
public function streamedListObjects(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model,
    string $type,
    string $relation,
    string $user,
    ?object $context = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Streams objects that a user has a specific relationship with.

Returns all objects of a given type that the specified user has a relationship with, using a streaming response for memory-efficient processing of large result sets. This is ideal for handling thousands of objects without loading them all into memory.

An error status from the server, such as 401 or 500, returns a Failure before anything is iterated. While you iterate, the generator delivers each object as it arrives and then throws a NetworkException when the stream carries an error, fails while it is read, or stops sending without ending: at once when the stream reports a read timeout, otherwise after 100 empty reads in a row. Objects delivered before the exception stay valid. A line longer than 1 MiB throws a SerializationException. Dropping the generator after you started reading it, but before its end, closes the response's body.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L906)

#### Parameters

| Name                | Type                                                                                                 | Description                                                          |
| ------------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to query                                                   |
| `$model`            | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model |
| `$type`             | `string`                                                                                             | The object type to find                                              |
| `$relation`         | `string`                                                                                             | The relationship to check                                            |
| `$user`             | `string`                                                                                             | The user to check relationships for                                  |
| `$context`          | `object` &#124; `null`                                                                               | Additional context for evaluation                                    |
| `$contextualTuples` | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Additional tuples for contextual evaluation                          |
| `$consistency`      | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level                               |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains Generator&lt;StreamedListObjectsResponseInterface&gt;, Failure contains Throwable

#### Throws

- `Throwable` — If request processing fails

### tupleExists

```php
public function tupleExists(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\TupleKeyInterface $tuple,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Checks whether a specific tuple is stored.

Use it to find out whether a relationship was written directly, such as whether anne was made a reader of a document. It reads stored tuples only and does not evaluate the model, so a relationship that only follows from other tuples is not found; use check() for that.

The answer costs one read, with the tuple's user, relation and object as the filter. The match is exact: a userset such as 'organization:acme#member' or a wildcard such as 'user:*' matches only a tuple written with that same user. A condition on the key is neither sent nor compared. An empty user, relation or object, or an empty store ID, returns a Failure and sends nothing.

**Check whether a reader tuple was written:**

```php
$isReader = $client
    ->tupleExists(store: $storeId, tuple: tuple('user:anne', 'reader', 'document:roadmap'))
    ->unwrap();

if (! $isReader) {
    echo "No reader tuple was written for anne\n";
}
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L947)

#### Parameters

| Name     | Type                                                         | Description                                                                |
| -------- | ------------------------------------------------------------ | -------------------------------------------------------------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to look in, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |
| `$tuple` | [`TupleKeyInterface`](Models/TupleKeyInterface.md)           | The tuple (for example user:anne reader document:roadmap)                  |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with true when the tuple is stored and false when it is not, or Failure with error details

#### Throws

- `Throwable`

### writeAssertions

```php
public function writeAssertions(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string $model,
    OpenFGA\Models\Collections\AssertionsInterface $assertions,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Replaces the assertions stored for an authorization model.

To add one, read the stored assertions first and write them all. An empty collection, or an empty store ID, returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L969)

#### Parameters

| Name          | Type                                                                                   | Description                           |
| ------------- | -------------------------------------------------------------------------------------- | ------------------------------------- |
| `$store`      | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store containing the model        |
| `$model`      | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model whose assertions to replace |
| `$assertions` | [`AssertionsInterface`](Models/Collections/AssertionsInterface.md)                     | The assertions to store               |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains true, Failure contains Throwable

#### Throws

- `Throwable`

### writeTuples

```php
public function writeTuples(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $writes = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $deletes = null,
    bool $transactional = true,
    int $maxParallelRequests = 1,
    int $maxTuplesPerChunk = 100,
    int $maxRetries = 0,
    float $retryDelaySeconds = 1.0,
    bool $stopOnFirstError = false,
    ?OpenFGA\Models\Enums\OnDuplicateWrites $onDuplicateWrites = null,
    ?OpenFGA\Models\Enums\OnMissingDeletes $onMissingDeletes = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Writes or deletes relationship tuples in a store.

This method supports both transactional (all-or-nothing) and non-transactional (independent chunks) modes. In transactional mode, all operations must succeed or the entire request fails, and one call holds at most 100 writes and deletes together; a larger one returns a Failure and sends nothing. In non-transactional mode, the operations are split into chunks, and each chunk is applied or refused as a whole. The call is then a Success when the server confirmed at least one chunk, so check `isCompleteSuccess()` on the response.

In non-transactional mode, a chunk is sent again only when the server answers 409, 429, or 5xx, up to `maxRetries` times (at most 10). The first retry waits `retryDelaySeconds` and each later one twice as long, unless the answer carries a readable `Retry-After`, whose wait replaces it. No wait is longer than 30 seconds. A chunk is never sent again after a connection failure, because the server may already have applied it.

`maxParallelRequests` sends up to that many chunks at once only when the PSR-18 client also implements HTTPlug's `HttpAsyncClient`, such as Guzzle 7 with `php-http/guzzle7-adapter`, or Symfony's `HttplugClient` with `guzzlehttp/promises`. With any other client, chunks are sent one after another. Results are reported in chunk order either way.

Without a model, the server uses the store's latest model. An empty model ID fails with ClientError::Validation and sends nothing.

The server fails a write of a tuple that already exists and a delete of a tuple that does not. `onDuplicateWrites: OnDuplicateWrites::IGNORE` skips a tuple already stored with the same condition; one stored with a different condition still fails. `onMissingDeletes: OnMissingDeletes::IGNORE` skips a tuple that does not exist. Every chunk of a non-transactional write carries the same settings.

**Transactional write (all-or-nothing):**

```php
// Create relationships - all succeed or all fail together
$writes = new TupleKeys([
    new TupleKey('user:anne', 'owner', 'document:budget'),
    new TupleKey('user:bob', 'viewer', 'document:budget'),
    new TupleKey('user:charlie', 'editor', 'document:roadmap'),
]);

$result = $client->writeTuples(
    store: 'store-id',
    model: 'model-id',
    writes: $writes
);

if ($result->succeeded()) {
    echo "Successfully wrote " . count($writes) . " relationships";
}
```

**Non-transactional batch processing:**

```php
// Process large datasets with parallel execution and partial success handling
$writes = new TupleKeys([
    // ... hundreds or thousands of tuples
]);

$result = $client->writeTuples(
    store: 'store-id',
    model: 'model-id',
    writes: $writes,
    transactional: false,
    maxParallelRequests: 5,
    maxTuplesPerChunk: 50,
    maxRetries: 2
);

$result->success(function($response) {
    if ($response->isCompleteSuccess()) {
        echo "All operations succeeded\n";
    } elseif ($response->isPartialSuccess()) {
        echo "Partial success: {$response->getSuccessfulChunks()}/{$response->getTotalChunks()} chunks\n";
        foreach ($response->getErrors() as $error) {
            echo "Error: " . $error->getMessage() . "\n";
        }
    }
});
```

**Updating permissions by adding and removing tuples:**

```php
$writes = new TupleKeys([
    new TupleKey('user:anne', 'editor', 'document:budget'), // Promote anne to editor
]);

$deletes = new TupleKeys([
    new TupleKey('user:bob', 'viewer', 'document:budget'), // Remove bob's access
]);

$client->writeTuples(
    store: 'store-id',
    model: 'model-id',
    writes: $writes,
    deletes: $deletes
);
```

**Replaying a sync that may have partly reached the server:**

```php
$client->writeTuples(
    store: 'store-id',
    writes: $writes,
    deletes: $deletes,
    onDuplicateWrites: OnDuplicateWrites::IGNORE,
    onMissingDeletes: OnMissingDeletes::IGNORE,
);
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Client.php#L992)

#### Parameters

| Name                   | Type                                                                                                 | Description                                                                                                                   |
| ---------------------- | ---------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `$store`               | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to modify                                                                                                           |
| `$model`               | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use; null for the store's latest model                                                             |
| `$writes`              | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Tuples to write; one that is already stored fails the write unless `$onDuplicateWrites` skips it                              |
| `$deletes`             | [`TupleKeysInterface`](Models/Collections/TupleKeysInterface.md) &#124; `null`                       | Tuples to delete, identified by user, relation and object; a condition on them is not sent                                    |
| `$transactional`       | `bool`                                                                                               | Whether to use transactional mode (default: true)                                                                             |
| `$maxParallelRequests` | `int`                                                                                                | Chunks sent at once when the HTTP client can send asynchronously, 1 to 20 (non-transactional only, default: 1)                |
| `$maxTuplesPerChunk`   | `int`                                                                                                | Maximum tuples per chunk, 1 to 100 (non-transactional only, default: 100)                                                     |
| `$maxRetries`          | `int`                                                                                                | Chunk retries, 0 to 10 (default: 0)                                                                                           |
| `$retryDelaySeconds`   | `float`                                                                                              | Retry wait in seconds, up to 30 (default: 1.0)                                                                                |
| `$stopOnFirstError`    | `bool`                                                                                               | Stop on first error (non-transactional only, default: false)                                                                  |
| `$onDuplicateWrites`   | [`OnDuplicateWrites`](Models/Enums/OnDuplicateWrites.md) &#124; `null`                               | How the server treats a write of a tuple already stored; null or Error fails, Ignore skips it only when its condition matches |
| `$onMissingDeletes`    | [`OnMissingDeletes`](Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats a delete of a tuple that does not exist; null or Error fails, Ignore skips it                           |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains WriteTuplesResponseInterface, Failure contains Throwable

#### Throws

- `Throwable`
