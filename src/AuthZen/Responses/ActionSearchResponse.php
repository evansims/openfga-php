<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use InvalidArgumentException;
use OpenFGA\AuthZen\Models\{Action, Page, PageInterface};
use OpenFGA\AuthZen\Models\Collections\{Actions, ActionsInterface};
use OpenFGA\Exceptions\{NetworkException, SerializationException};
use OpenFGA\Network\RequestManager;
use OpenFGA\Responses\Response;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;

/**
 * The actions an AuthZEN action search found, decoded from the server's response.
 *
 * A response without results reads as no results, and one without a page as unpaged.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see ActionSearchResponseInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class ActionSearchResponse extends Response implements ActionSearchResponseInterface
{
    private readonly ActionsInterface $results;

    private static ?SchemaInterface $schema = null;

    /**
     * @param ActionsInterface|null $results The actions in this page, or null for none
     * @param PageInterface|null    $page    The paging details, or null when the server does not page its results
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        ?ActionsInterface $results = null,
        private readonly ?PageInterface $page = null,
    ) {
        $this->results = $results ?? new Actions;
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
    ): ActionSearchResponseInterface {
        if (200 === $response->getStatusCode()) {
            $data = self::parseResponse($response, $request);

            $validator->registerSchema(Action::schema());
            $validator->registerSchema(Actions::schema());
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
                new SchemaProperty(name: 'results', type: 'object', className: Actions::class, required: false),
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
    public function getResults(): ActionsInterface
    {
        return $this->results;
    }
}
