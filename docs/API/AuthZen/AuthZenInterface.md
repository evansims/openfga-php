# AuthZenInterface

Ask OpenFGA authorization questions in the OpenID AuthZEN shape.

AuthZEN is a standard API for Policy Decision Points: a subject, an action and a resource in, a decision out. Use it when a gateway, a policy enforcement point or another service already speaks AuthZEN, or when you want to search for who can act on a resource, which resources a subject can reach, or which actions are allowed. Get it from `$client->authZen()`. Every call runs like any other client call: it returns a Success or a Failure, uses the client's language for its messages, and leaves its request in `$client->getLastRequest()`.

The AuthZEN endpoints must be enabled on the OpenFGA server; a server without them answers every call with a Failure holding `NetworkError::UndefinedEndpoint`.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`configuration()`](#configuration)
  - [`evaluate()`](#evaluate)
  - [`evaluations()`](#evaluations)
  - [`searchActions()`](#searchactions)
  - [`searchResources()`](#searchresources)
  - [`searchSubjects()`](#searchsubjects)

</details>

## Namespace

`OpenFGA\AuthZen`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php)

## Related Classes

- [AuthZen](../AuthZen/AuthZen.md) (implementation)

## Methods

### configuration

```php
public function configuration(StoreInterface|string $store): FailureInterface|SuccessInterface
```

Read the AuthZEN configuration of a store: its Policy Decision Point and the endpoints it serves.

Use it to point an AuthZEN client or gateway at OpenFGA without hard-coding its URLs.

**Discovering a store's AuthZEN endpoints:**

```php
$configuration = $client->authZen()->configuration(store: $storeId)->unwrap();

echo $configuration->getAccessEvaluationEndpoint();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php#L50)

#### Parameters

| Name     | Type                                                            | Description                                    |
| -------- | --------------------------------------------------------------- | ---------------------------------------------- |
| `$store` | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store, or its ID (for example '01JABCDEF') |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with a ConfigurationResponseInterface, or Failure with the error

### evaluate

```php
public function evaluate(
    StoreInterface|string $store,
    SubjectInterface $subject,
    ActionInterface $action,
    ResourceInterface $resource,
    object|null $context = null,
    AuthorizationModelInterface|string|null $model = null,
): FailureInterface|SuccessInterface
```

Ask whether a subject may perform an action on a resource.

This is AuthZEN's access evaluation: OpenFGA answers it as a check of the relation named by the action, so `new Action('viewer')` on `new Resource('document', 'roadmap')` asks whether the subject is a viewer of document:roadmap.

**Checking whether Anne can view the roadmap:**

```php
$allowed = $client->authZen()->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getDecision();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php#L82)

#### Parameters

| Name        | Type                                                                                                    | Description                                                                   |
| ----------- | ------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- |
| `$store`    | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID (for example '01JABCDEF')                                |
| `$subject`  | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md)                                             | Who is asking, for example `new Subject('user', 'anne')`                      |
| `$action`   | [`ActionInterface`](../AuthZen/Models/ActionInterface.md)                                               | What they want to do, for example `new Action('viewer')`                      |
| `$resource` | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md)                                           | What they want to do it to, for example `new Resource('document', 'roadmap')` |
| `$context`  | `object` &#124; `null`                                                                                  | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`            |
| `$model`    | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the store's latest model      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with an EvaluationResponseInterface, or Failure with the error

### evaluations

```php
public function evaluations(
    StoreInterface|string $store,
    EvaluationItemsInterface $evaluations,
    SubjectInterface|null $subject = null,
    ActionInterface|null $action = null,
    ResourceInterface|null $resource = null,
    object|null $context = null,
    EvaluationsSemantic|null $semantic = null,
    AuthorizationModelInterface|string|null $model = null,
): FailureInterface|SuccessInterface
```

Ask several access questions in one request.

The subject, action, resource and context given here are defaults: each evaluation uses them unless it sets its own. The decisions come back in the order of the evaluations. The semantic decides whether the server stops early, for example at the first denial.

**Checking what Anne may do with the roadmap:**

```php
$decisions = $client->authZen()->evaluations(
    store: $storeId,
    evaluations: new EvaluationItems([
        new EvaluationItem(action: new Action('viewer')),
        new EvaluationItem(action: new Action('editor')),
    ]),
    subject: new Subject('user', 'anne'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getEvaluations();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php#L131)

#### Parameters

| Name           | Type                                                                                                    | Description                                                                                      |
| -------------- | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| `$store`       | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID (for example '01JABCDEF')                                                   |
| `$evaluations` | [`EvaluationItemsInterface`](../AuthZen/Models/Collections/EvaluationItemsInterface.md)                 | The evaluations, each setting only what differs from the defaults                                |
| `$subject`     | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md) &#124; `null`                               | The subject every evaluation uses unless it sets its own                                         |
| `$action`      | [`ActionInterface`](../AuthZen/Models/ActionInterface.md) &#124; `null`                                 | The action every evaluation uses unless it sets its own                                          |
| `$resource`    | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md) &#124; `null`                             | The resource every evaluation uses unless it sets its own                                        |
| `$context`     | `object` &#124; `null`                                                                                  | Values for conditions every evaluation uses unless it sets its own                               |
| `$semantic`    | [`EvaluationsSemantic`](../AuthZen/Models/Enums/EvaluationsSemantic.md) &#124; `null`                   | How the server proceeds after each decision, or null for its default of running every evaluation |
| `$model`       | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the store's latest model                         |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with an EvaluationsResponseInterface, or Failure with the error

### searchActions

```php
public function searchActions(
    StoreInterface|string $store,
    SubjectInterface $subject,
    ResourceInterface $resource,
    object|null $context = null,
    string|null $pageToken = null,
    int|null $pageLimit = null,
    AuthorizationModelInterface|string|null $model = null,
): FailureInterface|SuccessInterface
```

Find the actions a subject may perform on a resource.

One page is fetched per call. When the page's next token is not empty, pass it as `$pageToken` to fetch the page after it.

**Listing what Anne may do with the roadmap:**

```php
$actions = $client->authZen()->searchActions(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getResults();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php#L174)

#### Parameters

| Name         | Type                                                                                                    | Description                                                                          |
| ------------ | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| `$store`     | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID (for example '01JABCDEF')                                       |
| `$subject`   | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md)                                             | Who is asking, for example `new Subject('user', 'anne')`                             |
| `$resource`  | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md)                                           | The resource, for example `new Resource('document', 'roadmap')`                      |
| `$context`   | `object` &#124; `null`                                                                                  | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`                   |
| `$pageToken` | `string` &#124; `null`                                                                                  | The next token of the previous page, or null for the first page                      |
| `$pageLimit` | `int` &#124; `null`                                                                                     | The most results the page may hold, from 1 to 1000, or null for the server's default |
| `$model`     | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the store's latest model             |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with an ActionSearchResponseInterface, or Failure with the error (a page limit outside 1 to 1000 fails without sending anything)

### searchResources

```php
public function searchResources(
    StoreInterface|string $store,
    SubjectInterface $subject,
    ActionInterface $action,
    ResourceFilterInterface $resource,
    object|null $context = null,
    string|null $pageToken = null,
    int|null $pageLimit = null,
    AuthorizationModelInterface|string|null $model = null,
): FailureInterface|SuccessInterface
```

Find the resources of a type on which a subject may perform an action.

One page is fetched per call. When the page's next token is not empty, pass it as `$pageToken` to fetch the page after it.

**Listing the documents Anne can view, 50 at a time:**

```php
$page = $client->authZen()->searchResources(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new ResourceFilter('document'),
    pageLimit: 50,
)->unwrap();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php#L219)

#### Parameters

| Name         | Type                                                                                                    | Description                                                                          |
| ------------ | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| `$store`     | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID (for example '01JABCDEF')                                       |
| `$subject`   | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md)                                             | Who is asking, for example `new Subject('user', 'anne')`                             |
| `$action`    | [`ActionInterface`](../AuthZen/Models/ActionInterface.md)                                               | The action, for example `new Action('viewer')`                                       |
| `$resource`  | [`ResourceFilterInterface`](../AuthZen/Models/ResourceFilterInterface.md)                               | The type of resource to find, for example `new ResourceFilter('document')`           |
| `$context`   | `object` &#124; `null`                                                                                  | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`                   |
| `$pageToken` | `string` &#124; `null`                                                                                  | The next token of the previous page, or null for the first page                      |
| `$pageLimit` | `int` &#124; `null`                                                                                     | The most results the page may hold, from 1 to 1000, or null for the server's default |
| `$model`     | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the store's latest model             |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with a ResourceSearchResponseInterface, or Failure with the error (a page limit outside 1 to 1000 fails without sending anything)

### searchSubjects

```php
public function searchSubjects(
    StoreInterface|string $store,
    ResourceInterface $resource,
    ActionInterface $action,
    SubjectFilterInterface $subject,
    object|null $context = null,
    string|null $pageToken = null,
    int|null $pageLimit = null,
    AuthorizationModelInterface|string|null $model = null,
): FailureInterface|SuccessInterface
```

Find the subjects of a type that may perform an action on a resource.

One page is fetched per call. When the page's next token is not empty, pass it as `$pageToken` to fetch the page after it.

**Listing the users who can view the roadmap:**

```php
$viewers = $client->authZen()->searchSubjects(
    store: $storeId,
    resource: new Resource('document', 'roadmap'),
    action: new Action('viewer'),
    subject: new SubjectFilter('user'),
)->unwrap()->getResults();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZenInterface.php#L265)

#### Parameters

| Name         | Type                                                                                                    | Description                                                                          |
| ------------ | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| `$store`     | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID (for example '01JABCDEF')                                       |
| `$resource`  | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md)                                           | The resource, for example `new Resource('document', 'roadmap')`                      |
| `$action`    | [`ActionInterface`](../AuthZen/Models/ActionInterface.md)                                               | The action, for example `new Action('viewer')`                                       |
| `$subject`   | [`SubjectFilterInterface`](../AuthZen/Models/SubjectFilterInterface.md)                                 | The type of subject to find, for example `new SubjectFilter('user')`                 |
| `$context`   | `object` &#124; `null`                                                                                  | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`                   |
| `$pageToken` | `string` &#124; `null`                                                                                  | The next token of the previous page, or null for the first page                      |
| `$pageLimit` | `int` &#124; `null`                                                                                     | The most results the page may hold, from 1 to 1000, or null for the server's default |
| `$model`     | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the store's latest model             |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with a SubjectSearchResponseInterface, or Failure with the error (a page limit outside 1 to 1000 fails without sending anything)
