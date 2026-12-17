<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use InvalidArgumentException;
use OpenFGA\AuthZen\Models\Collections\{Subjects, SubjectsInterface};
use OpenFGA\AuthZen\Models\{Page, PageInterface, Subject};
use OpenFGA\Exceptions\{NetworkException, SerializationException};
use OpenFGA\Network\RequestManager;
use OpenFGA\Responses\Response;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;

/**
 * The subjects an AuthZEN subject search found, decoded from the server's response.
 *
 * A response without results reads as no results, and one without a page as unpaged.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see SubjectSearchResponseInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class SubjectSearchResponse extends Response implements SubjectSearchResponseInterface
{
    private readonly SubjectsInterface $results;

    private static ?SchemaInterface $schema = null;

    /**
     * @param SubjectsInterface|null $results The subjects in this page, or null for none
     * @param PageInterface|null     $page    The paging details, or null when the server does not page its results
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        ?SubjectsInterface $results = null,
        private readonly ?PageInterface $page = null,
    ) {
        $this->results = $results ?? new Subjects;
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
    ): SubjectSearchResponseInterface {
        if (200 === $response->getStatusCode()) {
            $data = self::parseResponse($response, $request);

            $validator->registerSchema(Subject::schema());
            $validator->registerSchema(Subjects::schema());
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
                new SchemaProperty(name: 'results', type: 'object', className: Subjects::class, required: false),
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
    public function getResults(): SubjectsInterface
    {
        return $this->results;
    }
}
