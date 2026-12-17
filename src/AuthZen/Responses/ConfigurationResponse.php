<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use InvalidArgumentException;
use OpenFGA\Exceptions\{NetworkException, SerializationException};
use OpenFGA\Network\RequestManager;
use OpenFGA\Responses\Response;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;

/**
 * A store's AuthZEN configuration, decoded from the server's response.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see ConfigurationResponseInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class ConfigurationResponse extends Response implements ConfigurationResponseInterface
{
    private static ?SchemaInterface $schema = null;

    /**
     * @param string       $policyDecisionPoint       The PDP identifier, an HTTPS URL
     * @param string       $accessEvaluationEndpoint  The URL of the access evaluation endpoint
     * @param string|null  $accessEvaluationsEndpoint The URL of the batch evaluations endpoint, or null for none
     * @param string|null  $searchSubjectEndpoint     The URL of the subject search endpoint, or null for none
     * @param string|null  $searchResourceEndpoint    The URL of the resource search endpoint, or null for none
     * @param string|null  $searchActionEndpoint      The URL of the action search endpoint, or null for none
     * @param list<string> $capabilities              The capabilities the server supports, as URNs
     * @param string|null  $signedMetadata            The signed metadata JWT, or null for none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly string $policyDecisionPoint,
        private readonly string $accessEvaluationEndpoint,
        private readonly ?string $accessEvaluationsEndpoint = null,
        private readonly ?string $searchSubjectEndpoint = null,
        private readonly ?string $searchResourceEndpoint = null,
        private readonly ?string $searchActionEndpoint = null,
        private readonly array $capabilities = [],
        private readonly ?string $signedMetadata = null,
    ) {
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
    ): ConfigurationResponseInterface {
        if (200 === $response->getStatusCode()) {
            $data = self::parseResponse($response, $request);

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
                new SchemaProperty(name: 'policy_decision_point', type: 'string', required: true),
                new SchemaProperty(name: 'access_evaluation_endpoint', type: 'string', required: true),
                new SchemaProperty(name: 'access_evaluations_endpoint', type: 'string', required: false),
                new SchemaProperty(name: 'search_subject_endpoint', type: 'string', required: false),
                new SchemaProperty(name: 'search_resource_endpoint', type: 'string', required: false),
                new SchemaProperty(name: 'search_action_endpoint', type: 'string', required: false),
                new SchemaProperty(
                    name: 'capabilities',
                    type: 'array',
                    items: ['type' => 'string'],
                    required: false,
                    default: [],
                ),
                new SchemaProperty(name: 'signed_metadata', type: 'string', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getAccessEvaluationEndpoint(): string
    {
        return $this->accessEvaluationEndpoint;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getAccessEvaluationsEndpoint(): ?string
    {
        return $this->accessEvaluationsEndpoint;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getPolicyDecisionPoint(): string
    {
        return $this->policyDecisionPoint;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getSearchActionEndpoint(): ?string
    {
        return $this->searchActionEndpoint;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getSearchResourceEndpoint(): ?string
    {
        return $this->searchResourceEndpoint;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getSearchSubjectEndpoint(): ?string
    {
        return $this->searchSubjectEndpoint;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getSignedMetadata(): ?string
    {
        return $this->signedMetadata;
    }
}
