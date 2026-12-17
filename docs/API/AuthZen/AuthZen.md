# AuthZen

The client&#039;s AuthZEN calls, sent through the client&#039;s own HTTP service and schema validator. Get it from `$client-&gt;authZen()`. Each call runs inside the client&#039;s call wrapper, so it uses the client&#039;s language and leaves its request in `$client-&gt;getLastRequest()`, as every other client call does. The HTTP service and schema validator are fetched from the client inside each call, so a failure to build them comes back as that call&#039;s Failure.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php)

## Implements

- [`AuthZenInterface`](AuthZenInterface.md)

## Related Classes

- [AuthZenInterface](../AuthZen/AuthZenInterface.md) (interface)

## Methods

### configuration

```php
public function configuration(
    OpenFGA\Models\StoreInterface|string $store,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Read the AuthZEN configuration of a store: its Policy Decision Point and the endpoints it serves. Use it to point an AuthZEN client or gateway at OpenFGA without hard-coding its URLs.

**Discovering a store&#039;s AuthZEN endpoints:**

```php
$configuration = $client->authZen()->configuration(store: $storeId)->unwrap();

echo $configuration->getAccessEvaluationEndpoint();

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php#L65)

#### Parameters

| Name     | Type                                                            | Description                                              |
| -------- | --------------------------------------------------------------- | -------------------------------------------------------- |
| `$store` | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store, or its ID (for example &#039;01JABCDEF&#039;) |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with a ConfigurationResponseInterface, or Failure with the
error

```

### evaluate

```php
public function evaluate(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\AuthZen\Models\SubjectInterface $subject,
    OpenFGA\AuthZen\Models\ActionInterface $action,
    OpenFGA\AuthZen\Models\ResourceInterface $resource,
    ?object $context = NULL,
    ?OpenFGA\Models\AuthorizationModelInterface|string|null $model = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Ask whether a subject may perform an action on a resource. This is AuthZEN&#039;s access evaluation: OpenFGA answers it as a check of the relation named by the action, so `new Action(&#039;viewer&#039;)` on `new Resource(&#039;document&#039;, &#039;roadmap&#039;)` asks whether the subject is a viewer of document:roadmap.

**Checking whether Anne can view the roadmap:**

```php
$allowed = $client->authZen()->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getDecision();

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php#L84)

#### Parameters

| Name        | Type                                                                                                                  | Description                                                                  |
| ----------- | --------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `$store`    | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                                       | The store, or its ID (for example &#039;01JABCDEF&#039;)                     |
| `$subject`  | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md)                                                           | Who is asking, for example `new Subject(&#039;user&#039;, &#039;anne&#039;)` |
| `$action`   | [`ActionInterface`](../AuthZen/Models/ActionInterface.md)                                                             | What they want to do, for example `new Action(&#039;viewer&#039;)`           |
| `$resource` | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md)                                                         | What they want to do it to, for example                                      |
| `$context`  | `object` &#124; `null`                                                                                                | Values for conditions, for example                                           |
| `$model`    | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the                          |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with an EvaluationResponseInterface, or Failure with the error

### evaluations

```php
public function evaluations(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface $evaluations,
    ?OpenFGA\AuthZen\Models\SubjectInterface $subject = NULL,
    ?OpenFGA\AuthZen\Models\ActionInterface $action = NULL,
    ?OpenFGA\AuthZen\Models\ResourceInterface $resource = NULL,
    ?object $context = NULL,
    ?OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic $semantic = NULL,
    ?OpenFGA\Models\AuthorizationModelInterface|string|null $model = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Ask several access questions in one request. The subject, action, resource and context given here are defaults: each evaluation uses them unless it sets its own. The decisions come back in the order of the evaluations. The semantic decides whether the server stops early, for example at the first denial.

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php#L116)

#### Parameters

| Name           | Type                                                                                                                  | Description                                              |
| -------------- | --------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| `$store`       | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                                       | The store, or its ID (for example &#039;01JABCDEF&#039;) |
| `$evaluations` | [`EvaluationItemsInterface`](../AuthZen/Models/Collections/EvaluationItemsInterface.md)                               | The evaluations, each setting only what differs from     |
| `$subject`     | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md) &#124; `null`                                             | The subject every evaluation uses unless it sets its     |
| `$action`      | [`ActionInterface`](../AuthZen/Models/ActionInterface.md) &#124; `null`                                               | The action every evaluation uses unless it sets its      |
| `$resource`    | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md) &#124; `null`                                           | The resource every evaluation uses unless it sets its    |
| `$context`     | `object` &#124; `null`                                                                                                | Values for conditions every evaluation uses unless it    |
| `$semantic`    | [`EvaluationsSemantic`](../AuthZen/Models/Enums/EvaluationsSemantic.md) &#124; `null`                                 | How the server proceeds after each decision, or null     |
| `$model`       | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with an EvaluationsResponseInterface, or Failure with the
error

```

### searchActions

```php
public function searchActions(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\AuthZen\Models\SubjectInterface $subject,
    OpenFGA\AuthZen\Models\ResourceInterface $resource,
    ?object $context = NULL,
    ?string $pageToken = NULL,
    ?int $pageLimit = NULL,
    ?OpenFGA\Models\AuthorizationModelInterface|string|null $model = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Find the actions a subject may perform on a resource. One page is fetched per call. When the page&#039;s next token is not empty, pass it as `$pageToken` to fetch the page after it.

**Listing what Anne may do with the roadmap:**

```php
$actions = $client->authZen()->searchActions(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getResults();

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php#L152)

#### Parameters

| Name         | Type                                                                                                                  | Description                                                                  |
| ------------ | --------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `$store`     | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                                       | The store, or its ID (for example &#039;01JABCDEF&#039;)                     |
| `$subject`   | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md)                                                           | Who is asking, for example `new Subject(&#039;user&#039;, &#039;anne&#039;)` |
| `$resource`  | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md)                                                         | The resource, for example                                                    |
| `$context`   | `object` &#124; `null`                                                                                                | Values for conditions, for example                                           |
| `$pageToken` | `string` &#124; `null`                                                                                                | The next token of the previous page, or null for the                         |
| `$pageLimit` | `int` &#124; `null`                                                                                                   | The most results the page may hold, from 1 to 1000, or                       |
| `$model`     | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the                          |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with an ActionSearchResponseInterface, or Failure with the
error (a page limit outside 1 to 1000 fails without sending anything)

```

### searchResources

```php
public function searchResources(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\AuthZen\Models\SubjectInterface $subject,
    OpenFGA\AuthZen\Models\ActionInterface $action,
    OpenFGA\AuthZen\Models\ResourceFilterInterface $resource,
    ?object $context = NULL,
    ?string $pageToken = NULL,
    ?int $pageLimit = NULL,
    ?OpenFGA\Models\AuthorizationModelInterface|string|null $model = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Find the resources of a type on which a subject may perform an action. One page is fetched per call. When the page&#039;s next token is not empty, pass it as `$pageToken` to fetch the page after it.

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php#L186)

#### Parameters

| Name         | Type                                                                                                                  | Description                                                                  |
| ------------ | --------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| `$store`     | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                                       | The store, or its ID (for example &#039;01JABCDEF&#039;)                     |
| `$subject`   | [`SubjectInterface`](../AuthZen/Models/SubjectInterface.md)                                                           | Who is asking, for example `new Subject(&#039;user&#039;, &#039;anne&#039;)` |
| `$action`    | [`ActionInterface`](../AuthZen/Models/ActionInterface.md)                                                             | The action, for example `new Action(&#039;viewer&#039;)`                     |
| `$resource`  | [`ResourceFilterInterface`](../AuthZen/Models/ResourceFilterInterface.md)                                             | The type of resource to find, for example                                    |
| `$context`   | `object` &#124; `null`                                                                                                | Values for conditions, for example                                           |
| `$pageToken` | `string` &#124; `null`                                                                                                | The next token of the previous page, or null for the                         |
| `$pageLimit` | `int` &#124; `null`                                                                                                   | The most results the page may hold, from 1 to 1000, or                       |
| `$model`     | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the                          |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with a ResourceSearchResponseInterface, or Failure with the
error (a page limit outside 1 to 1000 fails without sending anything)

```

### searchSubjects

```php
public function searchSubjects(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\AuthZen\Models\ResourceInterface $resource,
    OpenFGA\AuthZen\Models\ActionInterface $action,
    OpenFGA\AuthZen\Models\SubjectFilterInterface $subject,
    ?object $context = NULL,
    ?string $pageToken = NULL,
    ?int $pageLimit = NULL,
    ?OpenFGA\Models\AuthorizationModelInterface|string|null $model = NULL,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface

```

Find the subjects of a type that may perform an action on a resource. One page is fetched per call. When the page&#039;s next token is not empty, pass it as `$pageToken` to fetch the page after it.

**Listing the users who can view the roadmap:**

```php
$viewers = $client->authZen()->searchSubjects(
    store: $storeId,
    resource: new Resource('document', 'roadmap'),
    action: new Action('viewer'),
    subject: new SubjectFilter('user'),
)->unwrap()->getResults();

```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/AuthZen.php#L222)

#### Parameters

| Name         | Type                                                                                                                  | Description                                              |
| ------------ | --------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| `$store`     | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                                       | The store, or its ID (for example &#039;01JABCDEF&#039;) |
| `$resource`  | [`ResourceInterface`](../AuthZen/Models/ResourceInterface.md)                                                         | The resource, for example                                |
| `$action`    | [`ActionInterface`](../AuthZen/Models/ActionInterface.md)                                                             | The action, for example `new Action(&#039;viewer&#039;)` |
| `$subject`   | [`SubjectFilterInterface`](../AuthZen/Models/SubjectFilterInterface.md)                                               | The type of subject to find, for example                 |
| `$context`   | `object` &#124; `null`                                                                                                | Values for conditions, for example                       |
| `$pageToken` | `string` &#124; `null`                                                                                                | The next token of the previous page, or null for the     |
| `$pageLimit` | `int` &#124; `null`                                                                                                   | The most results the page may hold, from 1 to 1000, or   |
| `$model`     | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` &#124; `string` &#124; `null` | The authorization model, or its ID, or null for the      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with a SubjectSearchResponseInterface, or Failure with the
error (a page limit outside 1 to 1000 fails without sending anything)

```

