Your application already has users, routes, and controllers. This guide shows you how to put OpenFGA checks behind them in Laravel, Symfony, or plain PHP, through one small authorization service that the rest of your code depends on instead of the SDK.

## Prerequisites

The examples connect with client credentials, read from these environment variables:

- `FGA_API_URL`: your OpenFGA server's URL
- `FGA_CLIENT_ID` and `FGA_CLIENT_SECRET`: your client credentials
- `FGA_ISSUER`: the token issuer, such as `auth.fga.dev`
- `FGA_AUDIENCE`: the token audience. If your issuer takes a scope instead, pass `audience: null` and a `scope`, as [Authentication](../Getting%20Started/Authentication.md#client-credentials-oidc) shows
- `FGA_STORE_ID`: your store's ID
- `FGA_MODEL_ID`: your authorization model's ID

For a pre-shared key or a server without authentication, change only the `authentication` argument, as [Authentication](../Getting%20Started/Authentication.md) shows. The examples also assume a model with `user` and `document` types, where a document has `viewer` and `editor` relations.

## An authorization service

Controllers and middleware need answers, such as whether Anne can edit this document, not SDK calls. Put those answers behind an interface of your own. Your framework code depends on it, and you can add a cache or swap in a fake for tests without touching that code. The interface also names the store and model it checks against, so a [cache](#caching-checks) can keep each one's answers apart:

```php
namespace App\Authorization;

interface AuthorizationInterface
{
    public function can(string $userId, string $relation, string $object): bool;

    public function grant(string $userId, string $relation, string $object): void;

    public function revoke(string $userId, string $relation, string $object): void;

    /**
     * @return list<string> The IDs of the objects of $type the user has $relation to, without the type prefix
     */
    public function objectIds(string $userId, string $relation, string $type): array;

    public function storeId(): string;

    public function modelId(): ?string;
}
```

The SDK implementation takes a client, a store, and a model:

```php
namespace App\Authorization;

use OpenFGA\ClientInterface;
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};

use function OpenFGA\{grant, revoke, tuple};

final readonly class AuthorizationService implements AuthorizationInterface
{
    public function __construct(
        private ClientInterface $client,
        private string $storeId,
        private ?string $modelId = null,
    ) {
    }

    public function can(string $userId, string $relation, string $object): bool
    {
        $response = $this->client->check(
            store: $this->storeId,
            model: $this->modelId,
            tuple: tuple("user:{$userId}", $relation, $object),
        )->unwrap();

        return true === $response->getAllowed();
    }

    public function grant(string $userId, string $relation, string $object): void
    {
        grant(
            tuples: tuple("user:{$userId}", $relation, $object),
            client: $this->client,
            store: $this->storeId,
            model: $this->modelId,
            onDuplicateWrites: OnDuplicateWrites::IGNORE,
        );
    }

    public function revoke(string $userId, string $relation, string $object): void
    {
        revoke(
            tuples: tuple("user:{$userId}", $relation, $object),
            client: $this->client,
            store: $this->storeId,
            model: $this->modelId,
            onMissingDeletes: OnMissingDeletes::IGNORE,
        );
    }

    public function objectIds(string $userId, string $relation, string $type): array
    {
        $response = $this->client->listObjects(
            store: $this->storeId,
            model: $this->modelId,
            type: $type,
            relation: $relation,
            user: "user:{$userId}",
        )->unwrap();

        return array_values(array_map(
            static fn (string $object): string => substr($object, strlen($type) + 1),
            $response->getObjects(),
        ));
    }

    public function storeId(): string
    {
        return $this->storeId;
    }

    public function modelId(): ?string
    {
        return $this->modelId;
    }
}
```

A few choices here matter in a web application:

- **A failed check throws.** `can()` unwraps the result of `check()`, so an unreachable server or a wrong store ID becomes an exception your framework logs and reports as a server error. The `allowed()` helper returns `false` both when access is denied and when the check fails, so behind a route it would turn an outage into a stream of "403 Forbidden" responses that look like ordinary denials.
- **Granting and revoking are idempotent.** `OnDuplicateWrites::IGNORE` lets you grant access the user already has, and `OnMissingDeletes::IGNORE` lets you revoke access that's already gone. Without them, both throw.
- **Object IDs lose their type.** OpenFGA returns objects such as `document:roadmap`, and `objectIds()` returns `roadmap`, ready for a database query. The server returns at most 1,000 objects by default, so for larger sets, filter in the database first and check each object instead.
- **No model ID** means the server uses the store's latest model.

## Laravel

These examples use Laravel 13. Laravel ships Guzzle, which gives the SDK the HTTP client and factories it needs, so install only the SDK:

```bash
composer require evansims/openfga-php
```

### Service provider

Bind the client and the service in a service provider, and register it in `bootstrap/providers.php`:

```php
namespace App\Providers;

use App\Authorization\{AuthorizationInterface, AuthorizationService};
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\{Client, ClientInterface};

final class OpenFgaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ClientInterface::class, static fn (): ClientInterface => new Client(
            url: config('openfga.url'),
            authentication: new ClientCredentialAuthentication(
                clientId: config('openfga.client_id'),
                clientSecret: config('openfga.client_secret'),
                audience: config('openfga.audience'),
                issuer: config('openfga.issuer'),
            ),
        ));

        $this->app->singleton(
            AuthorizationInterface::class,
            static fn (Application $app): AuthorizationInterface => new AuthorizationService(
                client: $app->make(ClientInterface::class),
                storeId: config('openfga.store_id'),
                modelId: config('openfga.model_id'),
            ),
        );
    }
}
```

Read the settings in `config/openfga.php`:

```php
return [
    'url' => env('FGA_API_URL', 'http://localhost:8080'),
    'store_id' => env('FGA_STORE_ID'),
    'model_id' => env('FGA_MODEL_ID'),
    'client_id' => env('FGA_CLIENT_ID'),
    'client_secret' => env('FGA_CLIENT_SECRET'),
    'issuer' => env('FGA_ISSUER'),
    'audience' => env('FGA_AUDIENCE'),
];
```

Laravel's `env()` gives `null` for a variable that isn't set, and a `null` audience is left out of the token request. If your issuer needs an audience, make sure `FGA_AUDIENCE` is set in every environment.

### Permission middleware

A route middleware checks the signed-in user against the object the route names. It takes the relation and the object type, and reads the object's ID from the route parameter of the same name:

```php
namespace App\Http\Middleware;

use App\Authorization\AuthorizationInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class CheckPermission
{
    public function __construct(
        private AuthorizationInterface $authorization,
    ) {
    }

    public function handle(Request $request, Closure $next, string $relation, string $type): Response
    {
        $user = $request->user();
        $objectId = $request->route()?->originalParameter($type);

        if (null === $user || null === $objectId) {
            abort(403);
        }

        if (! $this->authorization->can((string) $user->getAuthIdentifier(), $relation, "{$type}:{$objectId}")) {
            abort(403);
        }

        return $next($request);
    }
}
```

`originalParameter()` reads the ID from the URL even when route model binding has already replaced the parameter with a model. Give the middleware an alias in the `withMiddleware()` call of `bootstrap/app.php`. The rest of the file is as Laravel 13 creates it:

```php
use App\Http\Middleware\CheckPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\{Exceptions, Middleware};
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['permission' => CheckPermission::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })
    ->create();
```

Then protect your routes in `routes/web.php`:

```php
use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/documents', [DocumentController::class, 'index']);

    Route::get('/documents/{document}', [DocumentController::class, 'show'])
        ->middleware('permission:viewer,document');

    Route::put('/documents/{document}', [DocumentController::class, 'update'])
        ->middleware('permission:editor,document');
});
```

### Eloquent query scope

A local scope limits a query to the documents a user can reach:

```php
namespace App\Models;

use App\Authorization\AuthorizationInterface;
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Document extends Model
{
    use HasFactory;

    protected $fillable = ['title'];

    public function scopeAccessibleBy(Builder $query, User $user, string $relation): void
    {
        $ids = app(AuthorizationInterface::class)->objectIds((string) $user->id, $relation, 'document');

        $query->whereKey($ids);
    }
}
```

The controller lists, shows, and updates documents. The middleware has already checked `show` and `update`:

```php
namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

final class DocumentController extends Controller
{
    public function index(Request $request): Collection
    {
        return Document::accessibleBy($request->user(), 'viewer')->get();
    }

    public function show(Document $document): Document
    {
        return $document;
    }

    public function update(Request $request, Document $document): Document
    {
        $document->update($request->validate(['title' => ['required', 'string', 'max:255']]));

        return $document;
    }
}
```

## Symfony

These examples use Symfony 8 with the security bundle (`composer require symfony/security-bundle`). `Document` is a Doctrine entity, which Doctrine's entity value resolver loads from the `{id}` in the route.

### Service configuration

Configure the client and the service in `config/services.yaml`. The last line points `AuthorizationInterface` at `AuthorizationService`, so autowiring still knows which one to inject once you add a second implementation, such as the [caching decorator](#caching-checks):

```yaml
# config/services.yaml
services:
  _defaults:
    autowire: true
    autoconfigure: true

  App\:
    resource: "../src/"

  OpenFGA\Authentication\ClientCredentialAuthentication:
    arguments:
      $clientId: "%env(FGA_CLIENT_ID)%"
      $clientSecret: "%env(FGA_CLIENT_SECRET)%"
      $audience: "%env(FGA_AUDIENCE)%"
      $issuer: "%env(FGA_ISSUER)%"

  OpenFGA\ClientInterface:
    class: OpenFGA\Client
    arguments:
      $url: "%env(FGA_API_URL)%"
      $authentication: '@OpenFGA\Authentication\ClientCredentialAuthentication'

  App\Authorization\AuthorizationService:
    arguments:
      $storeId: "%env(FGA_STORE_ID)%"
      $modelId: "%env(FGA_MODEL_ID)%"

  App\Authorization\AuthorizationInterface: '@App\Authorization\AuthorizationService'
```

Autowiring also gives the client your application's PSR-18 HTTP client and PSR-17 factories, when it has them, such as Symfony's `Psr18Client`.

### Voter

A voter answers `isGranted()` and `#[IsGranted]` for attributes such as `openfga.viewer`. It builds the object from the subject's short class name and `getId()`, so a `Document` entity with ID `42` becomes `document:42`:

```php
namespace App\Security\Voter;

use App\Authorization\AuthorizationInterface;
use ReflectionClass;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\{Vote, Voter};
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * @extends Voter<string, object>
 */
final class OpenFgaVoter extends Voter
{
    private const string PREFIX = 'openfga.';

    public function __construct(
        private readonly AuthorizationInterface $authorization,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, self::PREFIX)
            && is_object($subject)
            && method_exists($subject, 'getId');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (! $user instanceof UserInterface) {
            return false;
        }

        $relation = substr($attribute, strlen(self::PREFIX));
        $type = strtolower((new ReflectionClass($subject))->getShortName());

        return $this->authorization->can($user->getUserIdentifier(), $relation, "{$type}:{$subject->getId()}");
    }
}
```

Use it from your controllers:

```php
namespace App\Controller;

use App\Entity\Document;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DocumentController extends AbstractController
{
    #[Route('/documents/{id}', methods: ['GET'])]
    #[IsGranted('openfga.viewer', subject: 'document')]
    public function show(Document $document): JsonResponse
    {
        return $this->json(['id' => $document->getId(), 'title' => $document->getTitle()]);
    }

    #[Route('/documents/{id}', methods: ['PUT'])]
    public function update(Document $document): JsonResponse
    {
        $this->denyAccessUnlessGranted('openfga.editor', $document);

        // Apply the changes here
        return $this->json(['id' => $document->getId(), 'title' => $document->getTitle()]);
    }
}
```

## Plain PHP

Without a container, build the service once at startup and pass it to the code that needs it:

```php
use App\Authorization\AuthorizationService;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Client;

$env = static fn (string $name): string => getenv($name)
    ?: throw new RuntimeException("Set the {$name} environment variable.");

$authorization = new AuthorizationService(
    client: new Client(
        url: $env('FGA_API_URL'),
        authentication: new ClientCredentialAuthentication(
            clientId: $env('FGA_CLIENT_ID'),
            clientSecret: $env('FGA_CLIENT_SECRET'),
            audience: $env('FGA_AUDIENCE'),
            issuer: $env('FGA_ISSUER'),
        ),
    ),
    storeId: $env('FGA_STORE_ID'),
    modelId: $env('FGA_MODEL_ID'),
);

$currentUserId = (string) $_SESSION['user_id'];

if (! $authorization->can($currentUserId, 'editor', 'document:roadmap')) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$authorization->grant('bob', 'viewer', 'document:roadmap');

$editableDocumentIds = $authorization->objectIds($currentUserId, 'editor', 'document');
```

## Caching checks

The same check often repeats within a few seconds, such as on every request for a page. A decorator caches answers in any PSR-16 cache. It asks the service it wraps for the store and model IDs and puts them in each key, so the key always names the store and model that gave the answer:

```php
namespace App\Authorization;

use Psr\SimpleCache\CacheInterface;

final readonly class CachedAuthorization implements AuthorizationInterface
{
    public function __construct(
        private AuthorizationInterface $authorization,
        private CacheInterface $cache,
        private int $ttl = 30,
    ) {
    }

    public function can(string $userId, string $relation, string $object): bool
    {
        $key = $this->key($userId, $relation, $object);
        $cached = $this->cache->get($key);

        if (is_bool($cached)) {
            return $cached;
        }

        $allowed = $this->authorization->can($userId, $relation, $object);
        $this->cache->set($key, $allowed, $this->ttl);

        return $allowed;
    }

    public function grant(string $userId, string $relation, string $object): void
    {
        $this->authorization->grant($userId, $relation, $object);
        $this->cache->delete($this->key($userId, $relation, $object));
    }

    public function revoke(string $userId, string $relation, string $object): void
    {
        $this->authorization->revoke($userId, $relation, $object);
        $this->cache->delete($this->key($userId, $relation, $object));
    }

    public function objectIds(string $userId, string $relation, string $type): array
    {
        return $this->authorization->objectIds($userId, $relation, $type);
    }

    public function storeId(): string
    {
        return $this->authorization->storeId();
    }

    public function modelId(): ?string
    {
        return $this->authorization->modelId();
    }

    private function key(string $userId, string $relation, string $object): string
    {
        $parts = [$this->storeId(), $this->modelId(), $userId, $relation, $object];

        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR));
    }
}
```

With the store and model IDs in the key, two stores, or two models of one store, can share a cache without answering for each other. The parts are encoded as JSON, so a `|` or any other character inside an ID can't make two keys collide. They're hashed because PSR-16 reserves characters such as `:` that object IDs contain, and a SHA-256 digest is 64 characters, the longest key every PSR-16 cache must accept. Keep the TTL short: a grant or revoke clears only its own key, but it can change other answers too. Removing Anne from a team, for example, changes every check that reached a document through that team.

### Using the cache in Laravel

Laravel's cache implements PSR-16, so the container gives you the default cache store as `CacheInterface`. In `OpenFgaServiceProvider`, bind `AuthorizationInterface` to the decorator, wrapped around the SDK service:

```php
namespace App\Providers;

use App\Authorization\{AuthorizationInterface, AuthorizationService, CachedAuthorization};
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\{Client, ClientInterface};
use Psr\SimpleCache\CacheInterface;

final class OpenFgaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ClientInterface::class, static fn (): ClientInterface => new Client(
            url: config('openfga.url'),
            authentication: new ClientCredentialAuthentication(
                clientId: config('openfga.client_id'),
                clientSecret: config('openfga.client_secret'),
                audience: config('openfga.audience'),
                issuer: config('openfga.issuer'),
            ),
        ));

        $this->app->singleton(
            AuthorizationInterface::class,
            static fn (Application $app): AuthorizationInterface => new CachedAuthorization(
                authorization: new AuthorizationService(
                    client: $app->make(ClientInterface::class),
                    storeId: config('openfga.store_id'),
                    modelId: config('openfga.model_id'),
                ),
                cache: $app->make(CacheInterface::class),
            ),
        );
    }
}
```

The middleware, the query scope, and the controller don't change: they ask for `AuthorizationInterface`, and now they get the cached service. A feature test that binds [the fake](#testing) replaces the cache along with the service.

### Using the cache in Symfony

Give the checks a cache pool of their own, so you can clear it without touching the rest of your application's cache. Add it to `config/packages/cache.yaml`:

```yaml
framework:
  cache:
    pools:
      cache.openfga:
        adapter: cache.app
```

Symfony's cache pools implement PSR-6, so wrap the pool in a `Psr16Cache` service of its own, `openfga.cache`. An ID of its own, instead of `Psr\SimpleCache\CacheInterface`, keeps services that autowire a PSR-16 cache off this pool, so clearing the pool clears only cached checks. Then give the decorator that cache and the SDK service, and point `AuthorizationInterface` at the decorator. In `config/services.yaml`, replace the last line, the `AuthorizationInterface` alias, with these services:

```yaml
  openfga.cache:
    class: Symfony\Component\Cache\Psr16Cache
    arguments: ["@cache.openfga"]

  App\Authorization\CachedAuthorization:
    arguments:
      $authorization: '@App\Authorization\AuthorizationService'
      $cache: "@openfga.cache"

  App\Authorization\AuthorizationInterface: '@App\Authorization\CachedAuthorization'
```

Name the `$authorization` argument: autowiring would otherwise pass the decorator `AuthorizationInterface`, which is now the decorator itself. The voter and your controllers don't change, and `php bin/console cache:pool:clear cache.openfga` clears every cached answer at once.

## Testing

Because your code depends on `AuthorizationInterface`, tests can replace the service with a fake that keeps grants in memory:

```php
namespace Tests\Fakes;

use App\Authorization\AuthorizationInterface;

final class FakeAuthorization implements AuthorizationInterface
{
    /** @var array<string, true> */
    private array $grants = [];

    public function can(string $userId, string $relation, string $object): bool
    {
        return isset($this->grants["{$userId}|{$relation}|{$object}"]);
    }

    public function grant(string $userId, string $relation, string $object): void
    {
        $this->grants["{$userId}|{$relation}|{$object}"] = true;
    }

    public function revoke(string $userId, string $relation, string $object): void
    {
        unset($this->grants["{$userId}|{$relation}|{$object}"]);
    }

    public function objectIds(string $userId, string $relation, string $type): array
    {
        $ids = [];

        foreach (array_keys($this->grants) as $grant) {
            [$grantedUser, $grantedRelation, $object] = explode('|', $grant);

            if ($grantedUser === $userId && $grantedRelation === $relation && str_starts_with($object, "{$type}:")) {
                $ids[] = substr($object, strlen($type) + 1);
            }
        }

        return $ids;
    }

    public function storeId(): string
    {
        return 'fake-store';
    }

    public function modelId(): ?string
    {
        return null;
    }
}
```

The fake grants exactly what you tell it to: unlike OpenFGA, it doesn't know that an editor is also a viewer. In a Laravel feature test, bind it in the container. This test assumes a `DocumentFactory` for the `Document` model:

```php
namespace Tests\Feature;

use App\Authorization\AuthorizationInterface;
use App\Models\{Document, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeAuthorization;
use Tests\TestCase;

final class DocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    private FakeAuthorization $authorization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorization = new FakeAuthorization();
        $this->app->instance(AuthorizationInterface::class, $this->authorization);
    }

    public function test_a_viewer_can_open_the_document(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->create();

        $this->authorization->grant((string) $user->id, 'viewer', "document:{$document->id}");

        $this->actingAs($user)->getJson("/documents/{$document->id}")->assertOk();
    }

    public function test_a_viewer_cannot_edit_the_document(): void
    {
        $user = User::factory()->create();
        $document = Document::factory()->create();

        $this->authorization->grant((string) $user->id, 'viewer', "document:{$document->id}");

        $this->actingAs($user)
            ->putJson("/documents/{$document->id}", ['title' => 'Q3 roadmap'])
            ->assertForbidden();
    }
}
```

## Related topics

- [Authentication](../Getting%20Started/Authentication.md) covers client credentials and pre-shared keys.
- [Queries](../Essentials/Queries.md) explains `check()` and `listObjects()` in depth.
- [Results](Results.md) shows how to handle a `Failure` instead of unwrapping it.
