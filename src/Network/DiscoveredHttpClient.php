<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use Psr\Http\Client\ClientInterface;
use PsrDiscovery\Discover;
use Symfony\Component\HttpClient\Psr18Client;

use function get_class_methods;
use function in_array;

/**
 * Find the PSR-18 client the SDK uses when the application gives it none.
 *
 * Symfony's client follows up to 20 redirects by default and sends a POST body again on a
 * 307 or 308, also to another host or to plain http. A token request carries the client
 * secret in its body and an API request carries your tuples, so the SDK turns redirects off
 * on a Symfony client it discovers, and the 3xx answer fails the call like any other error
 * status. A client the application passes in never comes through here.
 *
 * @internal Only RequestManager and PsrHttpClient call this, when they were given no HTTP client
 */
final class DiscoveredHttpClient
{
    /**
     * Discover a PSR-18 client, with redirects off when it is Symfony's.
     *
     * The discovered client itself is not changed: Symfony's withOptions() returns a copy.
     * Symfony added that method to Psr18Client in 6.2, so an older one is returned as it is
     * and still follows redirects. Any other client is returned as it is too.
     *
     * @return ClientInterface|null The client to send requests with, or null when none can be discovered
     */
    public static function find(): ?ClientInterface
    {
        $client = Discover::httpClient();

        if ($client instanceof Psr18Client && in_array('withOptions', get_class_methods($client), true)) {
            return $client->withOptions(['max_redirects' => 0]);
        }

        return $client;
    }
}
