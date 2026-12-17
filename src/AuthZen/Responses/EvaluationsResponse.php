<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use InvalidArgumentException;
use OpenFGA\AuthZen\Models\Collections\{EvaluationResults, EvaluationResultsInterface};
use OpenFGA\AuthZen\Models\EvaluationResult;
use OpenFGA\Exceptions\{NetworkException, SerializationException};
use OpenFGA\Network\RequestManager;
use OpenFGA\Responses\Response;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, SchemaValidatorInterface};
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;

/**
 * The answers to a batch of AuthZEN access evaluations, decoded from the server's response.
 *
 * A response without evaluations reads as no results.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see EvaluationsResponseInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class EvaluationsResponse extends Response implements EvaluationsResponseInterface
{
    private readonly EvaluationResultsInterface $evaluations;

    private static ?SchemaInterface $schema = null;

    /**
     * @param EvaluationResultsInterface|null $evaluations The results in the order the server returned them, or null
     *                                                     for none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(?EvaluationResultsInterface $evaluations = null)
    {
        $this->evaluations = $evaluations ?? new EvaluationResults;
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
    ): EvaluationsResponseInterface {
        if (200 === $response->getStatusCode()) {
            $data = self::parseResponse($response, $request);

            $validator->registerSchema(EvaluationResult::schema());
            $validator->registerSchema(EvaluationResults::schema());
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
                new SchemaProperty(
                    name: 'evaluations',
                    type: 'object',
                    className: EvaluationResults::class,
                    required: false,
                ),
            ],
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getEvaluations(): EvaluationResultsInterface
    {
        return $this->evaluations;
    }
}
