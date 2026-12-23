<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use Nyholm\Psr7\Response;
use OpenFGA\Client;
use OpenFGA\Exceptions\{ClientException, NetworkException};
use OpenFGA\Models\{AuthorizationModelInterface, TupleChangeInterface, TupleKeyInterface};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, ScriptedStream};
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;

use function array_map;
use function array_slice;
use function count;
use function is_array;
use function json_decode;
use function json_encode;
use function min;
use function OpenFGA\{changes, context, models, objects, read};
use function parse_str;
use function range;

/**
 * Read one paging field of a request, wherever the endpoint takes it.
 *
 * @param RequestInterface $request The request a listing sent
 * @param string           $field   The field to read, such as 'page_size'
 */
function pagingField(RequestInterface $request, string $field): ?string
{
    parse_str($request->getUri()->getQuery(), $query);
    $body = json_decode((string) $request->getBody(), true);
    $value = $query[$field] ?? (is_array($body) ? $body[$field] ?? null : null);

    return null === $value ? null : (string) $value;
}

/**
 * Answer a listing with numbered items, at most a page of them at a time.
 *
 * @param string $listing       The listing's field, such as 'tuples'
 * @param int    $total         How many items the server holds
 * @param int    $serverPage    The most items the server puts in one page
 * @param bool   $ignoresAsking Whether the server fills its page even when asked for fewer items
 */
function numberedListing(
    string $listing,
    int $total,
    int $serverPage,
    bool $ignoresAsking = false,
): RecordingHttpClient {
    $item = static fn (int $n): array => match ($listing) {
        'tuples' => ['key' => ['user' => 'user:anne', 'relation' => 'viewer', 'object' => "document:{$n}"],
            'timestamp' => '2026-01-01T00:00:00Z'],
        'changes' => ['tuple_key' => ['user' => 'user:anne', 'relation' => 'viewer', 'object' => "document:{$n}"],
            'operation' => 'TUPLE_OPERATION_WRITE', 'timestamp' => '2026-01-01T00:00:00Z'],
        default => ['id' => "document:{$n}", 'schema_version' => '1.1', 'type_definitions' => [['type' => 'user']]],
    };

    return new RecordingHttpClient(static function (RequestInterface $request) use (
        $listing,
        $total,
        $serverPage,
        $ignoresAsking,
        $item,
    ): ResponseInterface {
        $asked = pagingField($request, 'page_size');
        $size = null === $asked || $ignoresAsking ? $serverPage : min($serverPage, (int) $asked);
        $start = (int) pagingField($request, 'continuation_token');
        $numbers = array_slice(range(1, $total), $start, $size);
        $next = $start + count($numbers);

        return RecordingHttpClient::json(200, (string) json_encode([
            $listing => array_map($item, $numbers),
            'continuation_token' => $next < $total ? (string) $next : '',
        ]));
    });
}

/**
 * @param  array<AuthorizationModelInterface|TupleChangeInterface|TupleKeyInterface> $items
 * @return list<string>
 */
function numberedNames(array $items): array
{
    return array_map(static fn (object $item): string => match (true) {
        $item instanceof TupleKeyInterface => $item->getObject(),
        $item instanceof TupleChangeInterface => $item->getTupleKey()->getObject(),
        $item instanceof AuthorizationModelInterface => $item->getId(),
    }, $items);
}

/**
 * @param  RecordingHttpClient $http
 * @return list<string|null>
 */
function askedPageSizes(RecordingHttpClient $http): array
{
    return array_map(
        static fn (RequestInterface $request): ?string => pagingField($request, 'page_size'),
        $http->requests,
    );
}

function streamedObjectLine(int $number): string
{
    return '{"result":{"object":"document:' . $number . '"}}' . "\n";
}

function streamingClient(ScriptedStream $body): RecordingHttpClient
{
    return new RecordingHttpClient(static fn (): ResponseInterface => new Response(200, [], $body));
}

dataset('limited listings', [
    'read()' => ['tuples', static fn (?Client $client, ?int $maxItems): array => read(
        client: $client,
        store: 'store-1',
        maxItems: $maxItems,
    )],
    'changes()' => ['changes', static fn (?Client $client, ?int $maxItems): array => changes(
        client: $client,
        store: 'store-1',
        maxItems: $maxItems,
    )],
    'models()' => ['authorization_models', static fn (?Client $client, ?int $maxItems): array => models(
        client: $client,
        store: 'store-1',
        maxItems: $maxItems,
    )],
]);

dataset('limits that ask for nothing', ['zero' => [0], 'a negative number' => [-1]]);

test('a limit in the middle of a page returns that many items and asks only for what it still needs', function (
    string $listing,
    callable $list,
): void {
    $http = numberedListing($listing, total: 10, serverPage: 2);

    expect(numberedNames($list($http->client(), 3)))->toBe(['document:1', 'document:2', 'document:3']);
    expect(askedPageSizes($http))->toBe(['3', '1']);
})->with('limited listings');

test('a limit reached at the end of a page sends no further request', function (
    string $listing,
    callable $list,
): void {
    $http = numberedListing($listing, total: 10, serverPage: 2);

    expect(numberedNames($list($http->client(), 4)))
        ->toBe(['document:1', 'document:2', 'document:3', 'document:4']);
    expect(askedPageSizes($http))->toBe(['4', '2']);
})->with('limited listings');

test('a server that returns more than it was asked for still yields exactly the limit', function (
    string $listing,
    callable $list,
): void {
    $http = numberedListing($listing, total: 10, serverPage: 5, ignoresAsking: true);

    expect(numberedNames($list($http->client(), 2)))->toBe(['document:1', 'document:2']);
    expect($http->requests)->toHaveCount(1);
})->with('limited listings');

test('a limit above what the server holds returns every item', function (string $listing, callable $list): void {
    $http = numberedListing($listing, total: 3, serverPage: 2);

    expect($list($http->client(), 100))->toHaveCount(3);
    expect($http->requests)->toHaveCount(2);
})->with('limited listings');

test('a limit below 1 returns nothing and sends nothing', function (
    string $listing,
    callable $list,
    int $maxItems,
): void {
    $http = numberedListing($listing, total: 3, serverPage: 2);

    expect($list($http->client(), $maxItems))->toBe([]);
    expect($http->requests)->toBe([]);
})->with('limited listings')->with('limits that ask for nothing');

test('a limit below 1 still fails without a client', function (string $listing, callable $list): void {
    expect(static fn (): array => $list(null, 0))->toThrow(ClientException::class);
})->with('limited listings');

test('a limit below 1 still fails without a store', function (callable $list): void {
    $client = numberedListing('tuples', total: 1, serverPage: 1)->client();

    expect(static fn (): array => $list($client))->toThrow(ClientException::class);
})->with([
    'read()' => [static fn (Client $client): array => read(client: $client, maxItems: 0)],
    'changes()' => [static fn (Client $client): array => changes(client: $client, maxItems: 0)],
    'models()' => [static fn (Client $client): array => models(client: $client, maxItems: 0)],
    'objects()' => [static fn (Client $client): array => objects(
        'document',
        'viewer',
        'user:anne',
        client: $client,
        maxItems: 0,
    )],
]);

test('no limit gathers every page and asks for the usual page size', function (
    string $listing,
    callable $list,
): void {
    $http = numberedListing($listing, total: 5, serverPage: 2);
    $usual = 'authorization_models' === $listing ? null : '50';

    expect($list($http->client(), null))->toHaveCount(5);
    expect(askedPageSizes($http))->toBe([$usual, $usual, $usual]);
})->with('limited listings');

test('a limit does not raise the page size you chose', function (string $listing, callable $list): void {
    $http = numberedListing($listing, total: 10, serverPage: 10);

    expect($list($http->client()))->toHaveCount(5);
    expect(askedPageSizes($http))->toBe(['2', '2', '1']);
})->with([
    'read()' => ['tuples', static fn (Client $client): array => read(
        client: $client,
        store: 'store-1',
        pageSize: 2,
        maxItems: 5,
    )],
    'changes()' => ['changes', static fn (Client $client): array => changes(
        client: $client,
        store: 'store-1',
        pageSize: 2,
        maxItems: 5,
    )],
]);

test('models() with a limit asks for at most 50 models per page', function (): void {
    $http = numberedListing('authorization_models', total: 60, serverPage: 100);

    expect(models(client: $http->client(), store: 'store-1', maxItems: 51))->toHaveCount(51);
    expect(askedPageSizes($http))->toBe(['50', '1']);
});

test('a limit applies inside context()', function (): void {
    $http = numberedListing('tuples', total: 10, serverPage: 2);

    $tuples = context(static fn (): array => read(maxItems: 3), client: $http->client(), store: 'store-1');

    expect(numberedNames($tuples))->toBe(['document:1', 'document:2', 'document:3']);
    expect($http->requests)->toHaveCount(2);
});

test('objects() stops reading at the limit and closes the response body', function (): void {
    $body = new ScriptedStream(array_map(streamedObjectLine(...), range(1, 5)));
    $client = streamingClient($body)->client();

    expect(objects('document', 'viewer', 'user:anne', $client, 'store-1', maxItems: 2))
        ->toBe(['document:1', 'document:2']);
    expect($body->reads)->toBe(2);
    expect($body->closed)->toBeTrue();
    expect($client->getLastResponse()?->getBody())->toBe($body);
});

test('objects() returns exactly the limit when one read brings more', function (): void {
    $body = new ScriptedStream([
        streamedObjectLine(1) . streamedObjectLine(2) . streamedObjectLine(3),
        streamedObjectLine(4),
    ]);

    expect(objects('document', 'viewer', 'user:anne', streamingClient($body)->client(), 'store-1', maxItems: 2))
        ->toBe(['document:1', 'document:2']);
    expect($body->reads)->toBe(1);
    expect($body->closed)->toBeTrue();
});

test('objects() does not reach an error that the stream sends after the limit', function (): void {
    $body = new ScriptedStream([streamedObjectLine(1), new RuntimeException('connection reset')]);
    $client = streamingClient($body)->client();

    expect(objects('document', 'viewer', 'user:anne', $client, 'store-1', maxItems: 1))->toBe(['document:1']);
});

test('objects() returns what it has when closing the response body fails', function (): void {
    $body = new ScriptedStream([streamedObjectLine(1)], closeFails: new RuntimeException('already gone'));
    $client = streamingClient($body)->client();

    expect(objects('document', 'viewer', 'user:anne', $client, 'store-1', maxItems: 1))->toBe(['document:1']);
    expect($body->closed)->toBeTrue();
});

test('objects() without a limit reads the stream to its end', function (): void {
    $body = new ScriptedStream(array_map(streamedObjectLine(...), range(1, 5)));
    $client = streamingClient($body)->client();

    expect(objects('document', 'viewer', 'user:anne', $client, 'store-1'))->toHaveCount(5);
    expect($body->reads)->toBe(5);
    expect($body->closed)->toBeFalse();
});

test('objects() with a limit above what the stream holds returns every object', function (): void {
    $body = new ScriptedStream(array_map(streamedObjectLine(...), range(1, 3)));
    $client = streamingClient($body)->client();

    expect(objects('document', 'viewer', 'user:anne', $client, 'store-1', maxItems: 10))->toHaveCount(3);
});

test('objects() with a limit still fails when the stream breaks before it', function (): void {
    $body = new ScriptedStream([streamedObjectLine(1), new RuntimeException('connection reset')]);
    $client = streamingClient($body)->client();

    expect(static fn (): array => objects('document', 'viewer', 'user:anne', $client, 'store-1', maxItems: 2))
        ->toThrow(NetworkException::class);
});

test('objects() with a limit below 1 returns nothing and sends nothing', function (int $maxItems): void {
    $http = streamingClient(new ScriptedStream([streamedObjectLine(1)]));

    expect(objects('document', 'viewer', 'user:anne', $http->client(), 'store-1', maxItems: $maxItems))->toBe([]);
    expect($http->requests)->toBe([]);
})->with('limits that ask for nothing');
