<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen;

use Closure;
use OpenFGA\AuthZen\Models\{ActionInterface, ResourceFilterInterface, ResourceInterface, SubjectFilterInterface, SubjectInterface};
use OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\AuthZen\Requests\{ActionSearchRequest, ConfigurationRequest, EvaluationRequest, EvaluationsRequest, ResourceSearchRequest, SubjectSearchRequest};
use OpenFGA\AuthZen\Responses\{ActionSearchResponse, ConfigurationResponse, EvaluationResponse, EvaluationsResponse, ResourceSearchResponse, SubjectSearchResponse};
use OpenFGA\Exceptions\ClientError;
use OpenFGA\Messages;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Requests\RequestInterface;
use OpenFGA\Responses\ResponseInterface;
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Schemas\SchemaValidatorInterface;
use OpenFGA\Services\HttpServiceInterface;
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use Throwable;

/**
 * The client's AuthZEN calls, sent through the client's own HTTP service and schema validator.
 *
 * Get it from `$client->authZen()`. Each call runs inside the client's call wrapper, so it uses the client's
 * language and leaves its request in `$client->getLastRequest()`, as every other client call does. The HTTP
 * service and schema validator are fetched from the client inside each call, so a failure to build them comes
 * back as that call's Failure.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see AuthZenInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final readonly class AuthZen implements AuthZenInterface
{
    /**
     * @param Closure(): HttpServiceInterface                                                                                                                                       $getHttpService     The client's HTTP service getter, called inside each call
     * @param Closure(): SchemaValidatorInterface                                                                                                                                   $getSchemaValidator The client's schema validator getter, called inside each call
     * @param Closure(string, StoreInterface|string, AuthorizationModelInterface|string|null, callable(): (FailureInterface|SuccessInterface)): (FailureInterface|SuccessInterface) $runCall            The client's call wrapper, which records each call as an operation and runs it in the client's language
     *
     * @internal Built by `Client::authZen()`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private Closure $getHttpService,
        private Closure $getSchemaValidator,
        private Closure $runCall,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function configuration(StoreInterface | string $store): FailureInterface | SuccessInterface
    {
        return $this->call(
            'authZenConfiguration',
            $store,
            null,
            static fn (): ConfigurationRequest => new ConfigurationRequest(store: self::storeId($store)),
            ConfigurationResponse::fromResponse(...),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function evaluate(
        StoreInterface | string $store,
        SubjectInterface $subject,
        ActionInterface $action,
        ResourceInterface $resource,
        ?object $context = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface {
        return $this->call(
            'authZenEvaluation',
            $store,
            $model,
            static fn (): EvaluationRequest => new EvaluationRequest(
                store: self::storeId($store),
                subject: $subject,
                action: $action,
                resource: $resource,
                context: $context,
                model: self::modelId($model),
            ),
            EvaluationResponse::fromResponse(...),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function evaluations(
        StoreInterface | string $store,
        EvaluationItemsInterface $evaluations,
        ?SubjectInterface $subject = null,
        ?ActionInterface $action = null,
        ?ResourceInterface $resource = null,
        ?object $context = null,
        ?EvaluationsSemantic $semantic = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface {
        return $this->call(
            'authZenEvaluations',
            $store,
            $model,
            static fn (): EvaluationsRequest => new EvaluationsRequest(
                store: self::storeId($store),
                evaluations: $evaluations,
                subject: $subject,
                action: $action,
                resource: $resource,
                context: $context,
                semantic: $semantic,
                model: self::modelId($model),
            ),
            EvaluationsResponse::fromResponse(...),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function searchActions(
        StoreInterface | string $store,
        SubjectInterface $subject,
        ResourceInterface $resource,
        ?object $context = null,
        ?string $pageToken = null,
        ?int $pageLimit = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface {
        return $this->call(
            'authZenSearchActions',
            $store,
            $model,
            static fn (): ActionSearchRequest => new ActionSearchRequest(
                store: self::storeId($store),
                subject: $subject,
                resource: $resource,
                context: $context,
                pageToken: $pageToken,
                pageLimit: $pageLimit,
                model: self::modelId($model),
            ),
            ActionSearchResponse::fromResponse(...),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function searchResources(
        StoreInterface | string $store,
        SubjectInterface $subject,
        ActionInterface $action,
        ResourceFilterInterface $resource,
        ?object $context = null,
        ?string $pageToken = null,
        ?int $pageLimit = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface {
        return $this->call(
            'authZenSearchResources',
            $store,
            $model,
            static fn (): ResourceSearchRequest => new ResourceSearchRequest(
                store: self::storeId($store),
                subject: $subject,
                action: $action,
                resource: $resource,
                context: $context,
                pageToken: $pageToken,
                pageLimit: $pageLimit,
                model: self::modelId($model),
            ),
            ResourceSearchResponse::fromResponse(...),
        );
    }

    /**
     * @inheritDoc
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function searchSubjects(
        StoreInterface | string $store,
        ResourceInterface $resource,
        ActionInterface $action,
        SubjectFilterInterface $subject,
        ?object $context = null,
        ?string $pageToken = null,
        ?int $pageLimit = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface {
        return $this->call(
            'authZenSearchSubjects',
            $store,
            $model,
            static fn (): SubjectSearchRequest => new SubjectSearchRequest(
                store: self::storeId($store),
                resource: $resource,
                action: $action,
                subject: $subject,
                context: $context,
                pageToken: $pageToken,
                pageLimit: $pageLimit,
                model: self::modelId($model),
            ),
            SubjectSearchResponse::fromResponse(...),
        );
    }

    /**
     * Read the ID of an authorization model given as an object or an ID.
     *
     * @param  AuthorizationModelInterface|string|null $model The model, its ID (for example '01JMODEL'), or null
     * @return string|null                             The model ID, or null when no model was given
     */
    private static function modelId(AuthorizationModelInterface | string | null $model): ?string
    {
        return $model instanceof AuthorizationModelInterface ? $model->getId() : $model;
    }

    /**
     * Read the ID of a store given as an object or an ID.
     *
     * @param  StoreInterface|string $store The store, or its ID (for example '01JABCDEF')
     * @return string                The store ID
     */
    private static function storeId(StoreInterface | string $store): string
    {
        return $store instanceof StoreInterface ? $store->getId() : $store;
    }

    /**
     * Run one AuthZEN call through the client's call wrapper: build the request, send it, decode the response.
     *
     * The wrapper records the call as a telemetry operation under the given name, store and model, and runs it in
     * the client's language. Building the request inside the wrapper means its validation messages use the client's
     * language. The HTTP service and schema validator are fetched only after the request is built. Anything thrown
     * while building the request, fetching the services, sending or decoding becomes the Failure.
     *
     * @param string                                                                                            $operation    The operation name (for example 'authZenEvaluation')
     * @param StoreInterface|string                                                                             $store        The store the call targets
     * @param AuthorizationModelInterface|string|null                                                           $model        The model the call targets, if any
     * @param Closure(): RequestInterface                                                                       $buildRequest The request to send, built when the call runs
     * @param Closure(HttpResponseInterface, HttpRequestInterface, SchemaValidatorInterface): ResponseInterface $decode       The response's decoder, for example
     *                                                                                                                        `EvaluationResponse::fromResponse(...)`
     *
     * @throws Throwable If the client's call wrapper throws
     *
     * @return FailureInterface|SuccessInterface Success with the decoded response, or Failure with the error
     */
    private function call(
        string $operation,
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model,
        Closure $buildRequest,
        Closure $decode,
    ): FailureInterface | SuccessInterface {
        return ($this->runCall)(
            $operation,
            $store,
            $model,
            function () use ($buildRequest, $decode): FailureInterface | SuccessInterface {
                try {
                    $request = $buildRequest();
                    $httpService = ($this->getHttpService)();
                    $validator = ($this->getSchemaValidator)();
                    $response = $httpService->send($request);
                    $lastRequest = $httpService->getLastRequest();

                    if (! $lastRequest instanceof HttpRequestInterface) {
                        return new Failure(ClientError::Validation->exception(context: [
                            'message' => Translator::trans(Messages::NO_LAST_REQUEST_FOUND),
                        ]));
                    }

                    return new Success($decode($response, $lastRequest, $validator));
                } catch (Throwable $throwable) {
                    return new Failure($throwable);
                }
            },
        );
    }
}
