# ClientInterface

OpenFGA Client Interface for relationship-based access control operations.

This interface defines the complete API for interacting with OpenFGA services, providing methods for managing stores, authorization models, relationship tuples, and performing authorization checks. The client implements the Result pattern, returning Success or Failure objects instead of throwing exceptions.

All operations support OpenFGA's core concepts including stores for data isolation, authorization models for defining permission structures, and relationship tuples for expressing user-object relationships.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php)

## Related Classes

- [Client](Client.md) (implementation)

## Methods

### authZen

```php
public function authZen(): AuthZenInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L55)

#### Returns

[`AuthZenInterface`](AuthZen/AuthZenInterface.md) — A new AuthZEN client on each call, holding no state of its own

### batchCheck

```php
public function batchCheck(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    BatchCheckItemsInterface $checks,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L113)

#### Parameters

| Name           | Type                                                                                                 | Description                                                                                                                |
| -------------- | ---------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| `$store`       | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                                         | The store to check against                                                                                                 |
| `$model`       | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model to use, or null for the store's latest model                                                       |
| `$checks`      | [`BatchCheckItemsInterface`](Models/Collections/BatchCheckItemsInterface.md)                         | The batch check items; each item's tuple is sent without its condition, so put the values a condition needs in its context |
| `$consistency` | [`Consistency`](Models/Enums/Consistency.md) &#124; `null`                                           | Override the default consistency level for every check in the batch, for example Consistency::HIGHER_CONSISTENCY           |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains BatchCheckResponseInterface, Failure contains Throwable

### check

```php
public function check(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    TupleKeyInterface $tuple,
    bool|null $trace = null,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L165)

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

### createAuthorizationModel

```php
public function createAuthorizationModel(
    StoreInterface|string $store,
    TypeDefinitionsInterface $typeDefinitions,
    ConditionsInterface|null $conditions = null,
    SchemaVersion $schemaVersion = OpenFGA\Models\Enums\SchemaVersion::V1_1,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L217)

#### Parameters

| Name               | Type                                                                             | Description                              |
| ------------------ | -------------------------------------------------------------------------------- | ---------------------------------------- |
| `$store`           | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                     | The store to create the model in         |
| `$typeDefinitions` | [`TypeDefinitionsInterface`](Models/Collections/TypeDefinitionsInterface.md)     | The type definitions for the model       |
| `$conditions`      | [`ConditionsInterface`](Models/Collections/ConditionsInterface.md) &#124; `null` | The conditions for the model             |
| `$schemaVersion`   | [`SchemaVersion`](Models/Enums/SchemaVersion.md)                                 | The schema version to use (default: 1.1) |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains CreateAuthorizationModelResponseInterface, Failure contains Throwable

### createStore

```php
public function createStore(string $name): FailureInterface|SuccessInterface
```

Creates a new store with the given name.

Stores provide data isolation for different applications or environments. Each store maintains its own authorization models, relationship tuples, and provides complete separation from other stores.

Whitespace around the name is removed. A name that is then empty, or longer than 256 characters, returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L239)

#### Parameters

| Name    | Type     | Description                                      |
| ------- | -------- | ------------------------------------------------ |
| `$name` | `string` | The name for the new store, up to 256 characters |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains the new StoreInterface, Failure contains Throwable

### deleteStore

```php
public function deleteStore(StoreInterface|string $store): FailureInterface|SuccessInterface
```

Deletes a store.

It reads the store first, so a store that does not exist returns a Failure that names its ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L251)

#### Parameters

| Name     | Type                                                         | Description         |
| -------- | ------------------------------------------------------------ | ------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to delete |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains null, Failure contains Throwable

### dsl

```php
public function dsl(string $dsl): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L295)

#### Parameters

| Name   | Type     | Description             |
| ------ | -------- | ----------------------- |
| `$dsl` | `string` | The DSL string to parse |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains AuthorizationModelInterface, Failure contains Throwable, a SerializationException when the DSL syntax is invalid

### executeAssertions

```php
public function executeAssertions(
    StoreInterface|string $store,
    AuthorizationModelInterface|string $model,
    AssertionsInterface|null $assertions = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L345)

#### Parameters

| Name          | Type                                                                                   | Description                                                             |
| ------------- | -------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| `$store`      | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store to check against, or its ID                                   |
| `$model`      | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model to test, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |
| `$assertions` | [`AssertionsInterface`](Models/Collections/AssertionsInterface.md) &#124; `null`       | The assertions to run, or null to run the ones stored for the model     |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with the counts and each assertion's result, or Failure with error details

### expand

```php
public function expand(
    StoreInterface|string $store,
    TupleKeyInterface $tuple,
    AuthorizationModelInterface|string|null $model = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Expands a relationship on an object into the tree of usersets that grant it.

Use it to see why a relationship holds: the tree has the users and usersets written directly on the object, and the relations the model computes it from. It goes one level deep. A userset such as 'group:finance#member' and a computed relation are named, not resolved, so expand them in turn, or use listUsers() for the users themselves.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L368)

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

### getAssertionStatistics

```php
public function getAssertionStatistics(
    StoreInterface|string $store,
    AuthorizationModelInterface|string $model,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L409)

#### Parameters

| Name     | Type                                                                                   | Description                                                                                 |
| -------- | -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store the model belongs to, or its ID                                                   |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model whose assertions to analyze, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with the coverage statistics, or Failure with error details

### getAuthorizationModel

```php
public function getAuthorizationModel(
    StoreInterface|string $store,
    AuthorizationModelInterface|string $model,
): FailureInterface|SuccessInterface
```

Retrieves an authorization model by ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L421)

#### Parameters

| Name     | Type                                                                                   | Description                    |
| -------- | -------------------------------------------------------------------------------------- | ------------------------------ |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store containing the model |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model to retrieve          |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains GetAuthorizationModelResponseInterface, Failure contains Throwable

### getLastRequest

```php
public function getLastRequest(): ?Psr\Http\Message\RequestInterface
```

Retrieves the HTTP request the most recent call on the client sent.

After a call that sent several requests, such as a non-transactional writeTuples() in chunks, this is the last of them. After a call that sent nothing, such as one with rejected arguments, one whose authentication failed, or dsl(), this is null; it never describes an earlier call. The returned request shows `[redacted]` in place of credential headers, so it is for inspection and not for sending again. A token request to an identity provider is never recorded here.

With an HTTP service of your own, passed to the constructor as `httpService`, this and getLastResponse() rely on that service returning the same request instance from its getLastRequest() until it sends another request. Before the client's first call, both return what that service already holds.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L443)

#### Returns

`Psr\Http\Message\RequestInterface` &#124; `null` — The last request the most recent call sent, or null if it sent none

### getLastResponse

```php
public function getLastResponse(): ?Psr\Http\Message\ResponseInterface
```

Retrieves the HTTP response to the last request the most recent call on the client sent.

This is the response to the request that getLastRequest() returns, so after a call that sent several requests it answers the last of them. A response with an error status, or with a body over the size limit, is still recorded. When that request got no response, for example because the connection failed, this is null. After a call that sent nothing, such as one with rejected arguments, one whose authentication failed, or dsl(), both getLastRequest() and getLastResponse() are null; they never describe an earlier call. A token request to an identity provider, and its response, are never recorded here. With an HTTP service of your own, see getLastRequest() for what this relies on.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L460)

#### Returns

`Psr\Http\Message\ResponseInterface` &#124; `null` — The response to the last request the most recent call sent, or null if there is none

### getStore

```php
public function getStore(StoreInterface|string $store): FailureInterface|SuccessInterface
```

Retrieves store details by ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L468)

#### Parameters

| Name     | Type                                                         | Description           |
| -------- | ------------------------------------------------------------ | --------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to retrieve |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains GetStoreResponseInterface, Failure contains Throwable

### getTupleStatistics

```php
public function getTupleStatistics(
    StoreInterface|string $store,
    int|null $maxItems = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L504)

#### Parameters

| Name        | Type                                                         | Description                                                              |
| ----------- | ------------------------------------------------------------ | ------------------------------------------------------------------------ |
| `$store`    | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to count, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |
| `$maxItems` | `int` &#124; `null`                                          | The most tuples to read (for example 1000), or null for all              |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with the statistics array, or Failure with error details

### listAuthorizationModels

```php
public function listAuthorizationModels(
    StoreInterface|string $store,
    string|null $continuationToken = null,
    int|null $pageSize = null,
): FailureInterface|SuccessInterface
```

Lists authorization models in a store with pagination.

Each call returns one page, newest model first. A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server. An empty store ID returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L520)

#### Parameters

| Name                 | Type                                                         | Description                                      |
| -------------------- | ------------------------------------------------------------ | ------------------------------------------------ |
| `$store`             | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to list models from                    |
| `$continuationToken` | `string` &#124; `null`                                       | Token for pagination                             |
| `$pageSize`          | `int` &#124; `null`                                          | Maximum number of models per page, from 1 to 100 |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListAuthorizationModelsResponseInterface, Failure contains Throwable

### listObjects

```php
public function listObjects(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    string $type,
    string $relation,
    string $user,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L574)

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

### listStores

```php
public function listStores(
    string|null $continuationToken = null,
    ?int $pageSize = null,
    string|null $name = null,
): FailureInterface|SuccessInterface
```

Lists all stores with pagination.

Pass a name to find the stores with exactly that name instead of paging through every store.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L597)

#### Parameters

| Name                 | Type                         | Description                                                       |
| -------------------- | ---------------------------- | ----------------------------------------------------------------- |
| `$continuationToken` | `string` &#124; `null`       | Token for pagination                                              |
| `$pageSize`          | `positive-int` &#124; `null` | Maximum number of stores per page, from 1 to 100                  |
| `$name`              | `string` &#124; `null`       | Return only the stores with exactly this name, for example 'acme' |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ListStoresResponseInterface, Failure contains Throwable

### listTupleChanges

```php
public function listTupleChanges(
    StoreInterface|string $store,
    string|null $continuationToken = null,
    ?int $pageSize = null,
    string|null $type = null,
    DateTimeImmutable|null $startTime = null,
): FailureInterface|SuccessInterface
```

Lists changes to relationship tuples in a store.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L615)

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

### listUsers

```php
public function listUsers(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    string $object,
    string $relation,
    UserTypeFiltersInterface $userFilters,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L673)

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

### readAssertions

```php
public function readAssertions(
    StoreInterface|string $store,
    AuthorizationModelInterface|string $model,
): FailureInterface|SuccessInterface
```

Retrieves assertions for an authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L691)

#### Parameters

| Name     | Type                                                                                   | Description                     |
| -------- | -------------------------------------------------------------------------------------- | ------------------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store containing the model  |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model to get assertions for |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains ReadAssertionsResponseInterface, Failure contains Throwable

### readTuples

```php
public function readTuples(
    StoreInterface|string $store,
    ?OpenFGA\Models\TupleKeyInterface $tuple = null,
    string|null $continuationToken = null,
    ?int $pageSize = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Reads relationship tuples from a store with optional filtering and pagination.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L709)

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

### streamedListObjects

```php
public function streamedListObjects(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model,
    string $type,
    string $relation,
    string $user,
    object|null $context = null,
    TupleKeysInterface|null $contextualTuples = null,
    Consistency|null $consistency = null,
): FailureInterface|SuccessInterface
```

Streams objects that a user has a specific relationship with.

Returns all objects of a given type that the specified user has a relationship with, using a streaming response for memory-efficient processing of large result sets. This is ideal for handling thousands of objects without loading them all into memory.

An error status from the server, such as 401 or 500, returns a Failure before anything is iterated. While you iterate, the generator delivers each object as it arrives and then throws a NetworkException when the stream carries an error, fails while it is read, or stops sending without ending: at once when the stream reports a read timeout, otherwise after 100 empty reads in a row. Objects delivered before the exception stay valid. A line longer than 1 MiB throws a SerializationException. Dropping the generator after you started reading it, but before its end, closes the response's body.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L743)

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

### tupleExists

```php
public function tupleExists(StoreInterface|string $store, TupleKeyInterface $tuple): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L783)

#### Parameters

| Name     | Type                                                         | Description                                                                |
| -------- | ------------------------------------------------------------ | -------------------------------------------------------------------------- |
| `$store` | [`StoreInterface`](Models/StoreInterface.md) &#124; `string` | The store to look in, or its ID (for example '01HVMMBCMGZNT3SED4Z17ECXCA') |
| `$tuple` | [`TupleKeyInterface`](Models/TupleKeyInterface.md)           | The tuple (for example user:anne reader document:roadmap)                  |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success with true when the tuple is stored and false when it is not, or Failure with error details

### writeAssertions

```php
public function writeAssertions(
    StoreInterface|string $store,
    AuthorizationModelInterface|string $model,
    AssertionsInterface $assertions,
): FailureInterface|SuccessInterface
```

Replaces the assertions stored for an authorization model.

To add one, read the stored assertions first and write them all. An empty collection, or an empty store ID, returns a Failure and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L799)

#### Parameters

| Name          | Type                                                                                   | Description                           |
| ------------- | -------------------------------------------------------------------------------------- | ------------------------------------- |
| `$store`      | [`StoreInterface`](Models/StoreInterface.md) &#124; `string`                           | The store containing the model        |
| `$model`      | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) &#124; `string` | The model whose assertions to replace |
| `$assertions` | [`AssertionsInterface`](Models/Collections/AssertionsInterface.md)                     | The assertions to store               |

#### Returns

[`FailureInterface`](Results/FailureInterface.md) &#124; [`SuccessInterface`](Results/SuccessInterface.md) — Success contains true, Failure contains Throwable

### writeTuples

```php
public function writeTuples(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model = null,
    TupleKeysInterface|null $writes = null,
    TupleKeysInterface|null $deletes = null,
    bool $transactional = true,
    int $maxParallelRequests = 1,
    int $maxTuplesPerChunk = 100,
    int $maxRetries = 0,
    float $retryDelaySeconds = 1.0,
    bool $stopOnFirstError = false,
    OnDuplicateWrites|null $onDuplicateWrites = null,
    OnMissingDeletes|null $onMissingDeletes = null,
): FailureInterface|SuccessInterface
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

[View source](https://github.com/evansims/openfga-php/blob/main/src/ClientInterface.php#L929)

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
