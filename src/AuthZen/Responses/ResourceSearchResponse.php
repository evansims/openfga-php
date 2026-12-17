<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use InvalidArgumentException;
use OpenFGA\AuthZen\Models\Collections\{Resources, ResourcesInterface};
use OpenFGA\AuthZen\Models\{Page, PageInterface, Resource};
use OpenFGA\Exceptions\{NetworkException, SerializationException};
use OpenFGA\Network\RequestManager;
use OpenFGA\Responses\Response;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;

/**
 * The resources an AuthZEN resource search found, decoded from the server's response.
 *
 * A response without results reads as no results, and one without a page as unpaged.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see ResourceSearchResponseInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class ResourceSearchResponse extends Response implements ResourceSearchResponseInterface
{
    private readonly ResourcesInterface $results;

    private static ?SchemaInterface $schema = null;

    /**
     * @param ResourcesInterface|null $results The resources in this page, or null for none
     * @param PageInterface|null      $page    The paging details, or null when the server does not page its results
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        ?ResourcesInterface $results = null,
        private readonly ?PageInterface $page = null,
    ) {
        $this->results = $results ?? new Resources;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the API returns an error response, such as 404 when AuthZEN is not enabled
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   If JSON parsing or schema validation fails
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public static function fromResponse(
        HttpResponseInterface $response,
        HttpRequestInterface $request,
        SchemaValidatorInterface $validator,
    ): ResourceSearchResponseInterface {
        if (200 === $response->getStatusCode()) {
            $data = self::parseResponse($response, $request);

            $validator->registerSchema(Resource::schema());
            $validator->registerSchema(Resources::schema());
            $validator->registerSchema(Page::schema());
            $validator->registerSchema(self::schema());

            return $validator->validateAndTransform($data, self::class);
        }

        RequestManager::handleResponseException(
            response: $response,
            request: $request,
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'results', type: 'object', className: Resources::class, required: false),
                new SchemaProperty(name: 'page', type: 'object', className: Page::class, required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getPage(): ?PageInterface
    {
        return $this->page;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getResults(): ResourcesInterface
    {
        return $this->results;
    }
}
