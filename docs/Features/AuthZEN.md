AuthZEN lets you ask OpenFGA authorization questions in the shape of the OpenID AuthZEN Authorization API: a subject, an action, and a resource in, a decision out. This guide shows you how to turn it on, ask single and batched questions, search for who can do what, and read a store's AuthZEN configuration.

> [!WARNING]
> AuthZEN is experimental in OpenFGA. The server only serves it when you start it with `--experimentals=authzen`, and OpenFGA may change it in any release. The SDK follows suit: everything under `$client->authZen()` and the `OpenFGA\AuthZen` namespace is marked `@experimental` and carries no backward compatibility promise. It may change in a minor release.

## When to reach for AuthZEN

AuthZEN is a standard API for Policy Decision Points. API gateways, service meshes, and policy enforcement points that speak AuthZEN can ask OpenFGA for decisions without knowing anything about tuples or relations. Reach for it when:

- **A component you don't control already speaks AuthZEN.** Point it at OpenFGA and your authorization model answers its questions.
- **You want one vocabulary across services.** Subjects, actions, and resources read the same in every language and every PDP.
- **You need to search.** AuthZEN asks who can act on a resource, which resources a subject can reach, and which actions a subject may take, all with the same three building blocks.

For everything else, `check()`, `listObjects()`, and `listUsers()` remain the SDK's main way to query OpenFGA. See [Permission Queries](../Essentials/Queries.md).

## How OpenFGA reads an AuthZEN question

OpenFGA maps AuthZEN onto the model you already have:

| AuthZEN    | OpenFGA                                    | Example                              |
| ---------- | ------------------------------------------ | ------------------------------------ |
| Subject    | The user, as a type and an ID              | `new Subject('user', 'anne')`        |
| Action     | The relation, by name                      | `new Action('viewer')`               |
| Resource   | The object, as a type and an ID            | `new Resource('document', 'roadmap')` |
| Context    | Values for conditions, as on `check()`     | `(object) ['ip' => '10.0.0.1']`      |

So asking whether `user:anne` may `viewer` `document:roadmap` is the same question as checking the `viewer` relation.

## Enabling AuthZEN on the server

Start OpenFGA with the AuthZEN experiment turned on. The `--authzen-base-url` flag sets the public URL the server reports in its configuration endpoint:

```bash
docker run -p 127.0.0.1:8080:8080 openfga/openfga run \
  --experimentals=authzen \
  --authzen-base-url=http://localhost:8080
```

A server started without `--experimentals=authzen` answers every AuthZEN call with `404`, which the SDK returns as a `Failure` holding a `NetworkException` of kind `NetworkError::UndefinedEndpoint`. See [Handling a server without AuthZEN](#handling-a-server-without-authzen).

## Setup

The examples below share this setup: a store whose model has users who can view or edit documents, and two tuples.

```php
use OpenFGA\Client;

use function OpenFGA\{dsl, model, store, tuple, tuples, write};

$client = new Client(url: getenv('FGA_API_URL') ?: 'http://localhost:8080');

$storeId = store(name: 'document-system', client: $client);

$dsl = <<<DSL
model
  schema 1.1

type user

type document
  relations
    define viewer: [user]
    define editor: [user]
DSL;

$modelId = model(
    model: dsl(dsl: $dsl, client: $client),
    store: $storeId,
    client: $client,
);

write(
    tuples: tuples(
        tuple('user:anne', 'viewer', 'document:roadmap'),
        tuple('user:bob', 'editor', 'document:roadmap'),
    ),
    client: $client,
    store: $storeId,
    model: $modelId,
);

$authZen = $client->authZen();
```

Each call to `$client->authZen()` returns a new AuthZEN client that holds no state of its own. It sends through the client's HTTP client, authentication, retries, and language, and `$client->getLastRequest()` shows its requests like any other call, so you can call `$client->authZen()` wherever you need it or keep one in a variable, as here.

## Checking one access question

`evaluate()` asks whether a subject may perform an action on a resource. Like every client method, it returns a `Success` or a `Failure`:

```php
use OpenFGA\AuthZen\Models\{Action, Resource, Subject};

$canView = $authZen->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getDecision();

echo $canView ? "Anne can view the roadmap\n" : "Access denied\n";
```

Pass `context` when your model uses conditions. It takes an object, exactly as `check()` does:

```php
$canView = $authZen->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
    context: (object) ['ip_address' => $_SERVER['REMOTE_ADDR']],
)->unwrap()->getDecision();
```

## Asking several questions at once

`evaluations()` sends a batch of questions in one request. The `subject`, `action`, `resource`, and `context` you pass are defaults; each `EvaluationItem` sets only what differs. The decisions come back in the order of the items.

This is how a document page can decide which buttons to show with a single round trip:

```php
use OpenFGA\AuthZen\Models\{Action, EvaluationItem, EvaluationResultInterface, Resource, Subject};
use OpenFGA\AuthZen\Models\Collections\EvaluationItems;

$results = $authZen->evaluations(
    store: $storeId,
    evaluations: new EvaluationItems([
        new EvaluationItem(action: new Action('viewer')),
        new EvaluationItem(action: new Action('editor')),
    ]),
    subject: new Subject('user', 'anne'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getEvaluations();

[$canView, $canEdit] = array_map(
    static fn (EvaluationResultInterface $result): bool => $result->getDecision(),
    $results->toArray(),
);
```

With no items, the defaults are evaluated as one question, and you get one decision back.

### Stopping early

By default the server answers every item. Pass a semantic to let it stop early:

- `EvaluationsSemantic::EXECUTE_ALL` answers every item, the server's default.
- `EvaluationsSemantic::DENY_ON_FIRST_DENY` stops after the first denial, for "may Anne do all of these?"
- `EvaluationsSemantic::PERMIT_ON_FIRST_PERMIT` stops after the first permit, for "may Anne do any of these?"

```php
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;

$results = $authZen->evaluations(
    store: $storeId,
    evaluations: new EvaluationItems([
        new EvaluationItem(action: new Action('editor')),
        new EvaluationItem(action: new Action('viewer')),
    ]),
    subject: new Subject('user', 'anne'),
    resource: new Resource('document', 'roadmap'),
    semantic: EvaluationsSemantic::DENY_ON_FIRST_DENY,
)->unwrap()->getEvaluations();
```

When the server stops early, you get fewer results than items: one for each item it answered, in order.

## Searching

The three search methods turn an access question around. Each one leaves out one part of the question and asks the server to fill it in.

### Who can act on a resource

`searchSubjects()` finds the subjects of a type that may perform an action on a resource. `SubjectFilter` names the type to look for:

```php
use OpenFGA\AuthZen\Models\{Action, Resource, SubjectFilter};

$viewers = $authZen->searchSubjects(
    store: $storeId,
    resource: new Resource('document', 'roadmap'),
    action: new Action('viewer'),
    subject: new SubjectFilter('user'),
)->unwrap()->getResults();

foreach ($viewers as $viewer) {
    echo "{$viewer->getType()}:{$viewer->getId()} can view the roadmap\n";
}
```

### Which resources a subject can reach

`searchResources()` finds the resources of a type on which a subject may perform an action. `ResourceFilter` names the type to look for:

```php
use OpenFGA\AuthZen\Models\{Action, ResourceFilter, Subject};

$documents = $authZen->searchResources(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new ResourceFilter('document'),
)->unwrap()->getResults();
```

### What a subject may do

`searchActions()` finds the actions a subject may perform on a resource. With OpenFGA, those are the relations the subject has:

```php
use OpenFGA\AuthZen\Models\{Resource, Subject};

$actions = $authZen->searchActions(
    store: $storeId,
    subject: new Subject('user', 'bob'),
    resource: new Resource('document', 'roadmap'),
)->unwrap()->getResults();

foreach ($actions as $action) {
    echo "Bob may act as {$action->getName()} on the roadmap\n";
}
```

## Paging through search results

Each search call fetches one page. Pass `pageLimit` (1 to 1000) to cap its size; a limit outside that range fails with `ClientError::Validation` before anything is sent. `getPage()` returns the page details, or `null` when the server sent none. When `hasMore()` is true, pass the page's next token as `pageToken` to fetch the page after it:

```php
use OpenFGA\AuthZen\Models\{Action, ResourceFilter, Subject};

$token = null;

do {
    $response = $authZen->searchResources(
        store: $storeId,
        subject: new Subject('user', 'anne'),
        action: new Action('viewer'),
        resource: new ResourceFilter('document'),
        pageToken: $token,
        pageLimit: 100,
    )->unwrap();

    foreach ($response->getResults() as $document) {
        echo "Anne can view {$document->getId()}\n";
    }

    $page = $response->getPage();
    $token = $page?->hasMore() ? $page->getNextToken() : null;
} while (null !== $token);
```

The SDK doesn't fetch further pages for you. Keep the loop even when your server answers in one response. OpenFGA v1.23.1 accepts `pageLimit` but returns every result at once with no page, and a later release may page.

## Pinning an authorization model

`evaluate()`, `evaluations()`, `searchSubjects()`, `searchResources()`, and `searchActions()` take `model` last; `configuration()` has none. Without it, OpenFGA answers from the store's latest model. Pass a model, or its ID, to answer from a specific one, for example the model your deployment was tested against:

```php
$canView = $authZen->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
    model: $modelId,
)->unwrap()->getDecision();
```

The SDK sends the ID in the `Openfga-Authorization-Model-Id` header, and OpenFGA v1.23.1 honours it on all five methods: a model the store doesn't have fails with `NetworkError::Invalid` (the server answers `400 authorization_model_not_found`) rather than falling back to the latest model. An empty model ID fails with `ClientError::Validation` before anything is sent.

## Reading the configuration

`configuration()` reads a store's AuthZEN metadata: its Policy Decision Point and the URLs of the endpoints it serves. Use it to configure a gateway without hard-coding OpenFGA's URLs:

```php
$configuration = $authZen->configuration(store: $storeId)->unwrap();

echo "Policy Decision Point: {$configuration->getPolicyDecisionPoint()}\n";
echo "Evaluation endpoint: {$configuration->getAccessEvaluationEndpoint()}\n";
echo "Subject search endpoint: {$configuration->getSearchSubjectEndpoint()}\n";
```

The URLs start with the server's `--authzen-base-url`. The optional endpoints and `getSignedMetadata()` return `null` when the server leaves them out.

## Handling a server without AuthZEN

A server that doesn't have AuthZEN enabled fails each call with `NetworkError::UndefinedEndpoint`. Check for it when you can fall back to `check()`. Any other failure still throws from `unwrap()`, so an outage doesn't turn into a denial:

```php
use OpenFGA\Exceptions\{NetworkError, NetworkException};

use function OpenFGA\tuple;

$result = $authZen->evaluate(
    store: $storeId,
    subject: new Subject('user', 'anne'),
    action: new Action('viewer'),
    resource: new Resource('document', 'roadmap'),
);

if ($result->failed()
    && $result->err() instanceof NetworkException
    && NetworkError::UndefinedEndpoint === $result->err()->kind()) {
    $canView = $client->check(
        store: $storeId,
        model: $modelId,
        tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
    )->unwrap()->getAllowed();
} else {
    $canView = $result->unwrap()->getDecision();
}
```

## Related topics

- [Permission Queries](../Essentials/Queries.md) covers `check()`, `listObjects()`, and `listUsers()`, the stable way to ask the same questions.
- [Results](Results.md) explains the `Success` and `Failure` every AuthZEN call returns.
- [Exceptions](Exceptions.md) lists the error kinds, including `NetworkError::UndefinedEndpoint`.
- The [OpenFGA AuthZEN documentation](https://openfga.dev/docs/interacting/authzen) and the [AuthZEN Authorization API](https://openid.net/specs/authorization-api-1_0.html) describe the protocol.
