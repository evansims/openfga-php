<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Authentication\AuthenticationInterface;
use OpenFGA\Client;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

use function count;

/**
 * PSR-18 client for tests that records every request and answers with a handler.
 *
 * Use it to drive a real Client end to end without a network: the handler decides
 * each response from the request and its 1-based number, and may throw to simulate
 * a transport failure or to stop a runaway loop.
 */
final class RecordingHttpClient implements ClientInterface
{
    /**
     * @var list<RequestInterface>
     */
    public array $requests = [];

    /**
     * @param Closure(RequestInterface, int): ResponseInterface $handler Builds the response; its second argument is the 1-based request number
     */
    public function __construct(private readonly Closure $handler)
    {
    }

    /**
     * Build a JSON response with the given status and body.
     *
     * @param int    $status The HTTP status code (for example 200)
     * @param string $body   The raw response body
     */
    public static function json(int $status, string $body): ResponseInterface
    {
        return new Response($status, ['Content-Type' => 'application/json'], $body);
    }

    /**
     * Build a Client that sends every request through this recorder.
     *
     * @param ?AuthenticationInterface $authentication Optional authentication strategy for the client
     * @param array<string, mixed>     $options        Extra named arguments for the Client constructor
     */
    public function client(?AuthenticationInterface $authentication = null, array $options = []): Client
    {
        $factory = new Psr17Factory;

        $arguments = array_merge([
            'url' => 'https://fga.example.test',
            'authentication' => $authentication,
            'httpClient' => $this,
            'httpResponseFactory' => $factory,
            'httpStreamFactory' => $factory,
            'httpRequestFactory' => $factory,
            'httpMaxRetries' => 0,
        ], $options);

        return new Client(...$arguments);
    }

    /**
     * Record the request and answer with the handler's response.
     *
     * @param RequestInterface $request The outgoing request
     */
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return ($this->handler)($request, count($this->requests));
    }
}
