<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Implementations\Psr18\Clients;

/**
 * Runs test code while no PSR-18 client can be discovered.
 *
 * It empties PSR-18 discovery for the length of the callable and then puts back
 * the candidates and the client in use, so a test can build a Client or a
 * RequestManager without an HTTP client and leave discovery as it found it.
 */
final class UndiscoverableHttpClient
{
    /**
     * Run a callable with PSR-18 discovery empty, then restore discovery.
     *
     * @template T
     *
     * @param  callable(): T $callback The test code to run without a discoverable client
     * @return T             What the callable returns
     */
    public static function during(callable $callback): mixed
    {
        $candidates = CandidatesCollection::create(Clients::candidates()->all());
        $using = Clients::using();
        Clients::use(null);
        Clients::set(CandidatesCollection::create());

        try {
            return $callback();
        } finally {
            Clients::set($candidates);
            Clients::use($using);
        }
    }
}
