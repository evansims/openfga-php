<?php

declare(strict_types=1);

use Buzz\Client\Curl;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\{Client, Language, Messages};
use OpenFGA\Services\{AssertionServiceInterface, TupleServiceInterface};
use OpenFGA\Translation\Translator;
use PHPUnit\Framework\TestCase;
use PsrDiscovery\Implementations\Psr17\{RequestFactories, ResponseFactories, StreamFactories};
use PsrDiscovery\Implementations\Psr18\Clients;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

define('OPENFGA_TESTS_DIR', __DIR__);

require_once implode(DIRECTORY_SEPARATOR, [OPENFGA_TESTS_DIR, '..', 'vendor', 'autoload.php']);

require_once implode(DIRECTORY_SEPARATOR, [OPENFGA_TESTS_DIR, 'bootstrap.php']);

ini_set('zend.exception_ignore_args', '0');

pest()->extend(TestCase::class)->in(__DIR__);

// Global beforeEach to reset translator state
beforeEach(function (): void {
    // Reset translator to ensure consistent state for tests
    Translator::reset();
});

// Setup integration test factories for all tests in Integration directory
uses()->beforeEach(function (): void {
    setupIntegrationTestFactories();
})->in('Integration');

/**
 * Helper function to get translated messages in tests.
 *
 * @param  Messages             $message    The message enum case
 * @param  array<string, mixed> $parameters Parameters to substitute in the message
 * @param  Language|null        $language   Optional language override
 * @return string               The translated message
 */
function trans(Messages $message, array $parameters = [], ?Language $language = null): string
{
    return Translator::trans($message, $parameters, $language);
}

/**
 * Helper function to get the OpenFGA API URL for tests.
 *
 * Uses the FGA_API_URL environment variable if set (assigned by docker-compose),
 * otherwise falls back to a local URL that works for local OpenFGA instances.
 *
 * @return string The OpenFGA API URL
 */
function getOpenFgaUrl(): string
{
    return getenv('FGA_API_URL') ?: 'http://127.0.0.1:8080';
}

/**
 * Helper function to get the OpenTelemetry Collector URL for tests.
 *
 * Uses the OTEL_COLLECTOR_URL environment variable if set (assigned by docker-compose),
 * otherwise falls back to a local URL that works for local OpenTelemetry Collector instances.
 *
 * @return string The OpenTelemetry Collector metrics URL
 */
function getOtelCollectorUrl(): string
{
    return getenv('OTEL_COLLECTOR_URL') ?: 'http://127.0.0.1:8889';
}

/**
 * Helper function to get the URL of the OpenFGA server that requires a pre-shared key.
 *
 * Uses the FGA_PRESHARED_API_URL environment variable if set, otherwise falls back
 * to the port docker-compose.integration.yml publishes for that server.
 *
 * @return string The pre-shared key OpenFGA API URL
 */
function getPresharedOpenFgaUrl(): string
{
    return getenv('FGA_PRESHARED_API_URL') ?: 'http://127.0.0.1:8081';
}

/**
 * Helper function to get the URL of the OpenFGA server that requires OIDC tokens.
 *
 * Uses the FGA_OIDC_API_URL environment variable if set, otherwise falls back
 * to the port docker-compose.integration.yml publishes for that server.
 *
 * @return string The OIDC OpenFGA API URL
 */
function getOidcOpenFgaUrl(): string
{
    return getenv('FGA_OIDC_API_URL') ?: 'http://127.0.0.1:8082';
}

/**
 * Helper function to get the token endpoint of the mock OAuth 2.0 issuer for tests.
 *
 * Uses the FGA_TOKEN_ISSUER environment variable if set, otherwise falls back
 * to the token endpoint of the mock issuer that docker-compose.integration.yml starts.
 *
 * @return string The token endpoint URL
 */
function getTokenIssuerUrl(): string
{
    return getenv('FGA_TOKEN_ISSUER') ?: 'http://127.0.0.1:8090/default/token';
}

/**
 * Helper function to get the assertion service a client builds for a store.
 *
 * Calls the client's private getAssertionServiceForStore() through a closure bound to the client, so
 * integration tests exercise the same wiring the client uses in production.
 *
 * @param  Client                    $client  The client whose assertion service to return
 * @param  string                    $storeId The store the service works with
 * @return AssertionServiceInterface The client's own assertion service for that store
 */
function assertionServiceOf(Client $client, string $storeId): AssertionServiceInterface
{
    return Closure::bind(
        fn (): AssertionServiceInterface => $this->getAssertionServiceForStore($storeId),
        $client,
        Client::class,
    )();
}

/**
 * Helper function to get the tuple service a client builds for itself.
 *
 * Calls the client's private getTupleService() through a closure bound to the client, so
 * integration tests exercise the same wiring the client uses in production.
 *
 * @param  Client                $client The client whose tuple service to return
 * @return TupleServiceInterface The client's own tuple service
 */
function tupleServiceOf(Client $client): TupleServiceInterface
{
    return Closure::bind(fn (): TupleServiceInterface => $this->getTupleService(), $client, Client::class)();
}

/**
 * Register the PSR implementations the integration tests use with discovery.
 *
 * Tells psr-discovery to return a Buzz cURL client and Nyholm factories, so a
 * Client built without an HTTP client or factories sends real requests instead
 * of finding the mock client among the development dependencies.
 */
function setupIntegrationTestFactories(): void
{
    $factory = new Psr17Factory;
    Clients::use(new Curl($factory));
    RequestFactories::use($factory);
    ResponseFactories::use($factory);
    StreamFactories::use($factory);
}

/**
 * Helper function to get what each way of dumping a value prints for it.
 *
 * var_dump() and print_r() go through __debugInfo(). dump() from symfony/var-dumper,
 * var_export() and an (array) cast read an object's properties directly, so a test that
 * checks all of them sees a value that only __debugInfo() hides. The dump() output is
 * plain text with no limit on depth, items or string length. The array cast is a walk
 * through every object and array the value reaches: each object is cast to an array once,
 * and a SensitiveParameterValue or a Closure is recorded by its class name only.
 *
 * @param  mixed                 $value  The value to dump (for example a Client after a call)
 * @param  bool                  $export Whether to include var_export(), which warns on a circular reference
 * @return array<string, string> What each dumper prints for the value, keyed by the dumper's name
 */
function dumpsOf(mixed $value, bool $export = true): array
{
    ob_start();
    var_dump($value);
    $dumps = ['var_dump' => (string) ob_get_clean(), 'print_r' => print_r($value, true)];

    $cloner = new VarCloner;
    $cloner->setMaxItems(-1);
    $cloner->setMaxString(-1);
    $dumper = new CliDumper;
    $dumper->setColors(false);
    $dumps['dump'] = (string) $dumper->dump($cloner->cloneVar($value)->withMaxDepth(-1), true);

    $visited = new WeakMap;
    $texts = [];
    $walk = static function (mixed $item) use (&$walk, &$texts, $visited): void {
        if ($item instanceof SensitiveParameterValue || $item instanceof Closure) {
            $texts[] = $item::class;

            return;
        }

        if (is_object($item)) {
            if (isset($visited[$item])) {
                return;
            }

            $visited[$item] = true;
            $texts[] = $item::class;
            $item = (array) $item;
        }

        if (is_string($item)) {
            $texts[] = $item;
        }

        if (is_array($item)) {
            foreach ($item as $key => $child) {
                $texts[] = (string) $key;
                $walk($child);
            }
        }
    };
    $walk($value);
    $dumps['array cast'] = implode("\n", $texts);

    if ($export) {
        $dumps['var_export'] = var_export($value, true);
    }

    return $dumps;
}

/**
 * Name the dumpers whose output shows the test secret.
 *
 * @param  array<string, string> $dumps What each dumper printed, keyed by the dumper's name (for example dumpsOf())
 * @return list<string>          The names of the dumpers that printed 'SECRET-VALUE', in the order given
 */
function leakingDumpers(array $dumps): array
{
    return array_keys(array_filter($dumps, static fn (string $dump): bool => str_contains($dump, 'SECRET-VALUE')));
}
