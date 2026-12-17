<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen;

use OpenFGA\AuthZen\Models\{ActionInterface, ResourceFilterInterface, ResourceInterface, SubjectFilterInterface, SubjectInterface};
use OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Results\{FailureInterface, SuccessInterface};

/**
 * Ask OpenFGA authorization questions in the OpenID AuthZEN shape.
 *
 * AuthZEN is a standard API for Policy Decision Points: a subject, an action and a resource in, a decision out. Use
 * it when a gateway, a policy enforcement point or another service already speaks AuthZEN, or when you want to
 * search for who can act on a resource, which resources a subject can reach, or which actions are allowed. Get it
 * from `$client->authZen()`. Every call runs like any other client call: it returns a Success or a Failure, uses the
 * client's language for its messages, and leaves its request in `$client->getLastRequest()`.
 *
 * The AuthZEN endpoints must be enabled on the OpenFGA server; a server without them answers every call with a
 * Failure holding `NetworkError::UndefinedEndpoint`.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface AuthZenInterface
{
    /**
     * Read the AuthZEN configuration of a store: its Policy Decision Point and the endpoints it serves.
     *
     * Use it to point an AuthZEN client or gateway at OpenFGA without hard-coding its URLs.
     *
     * @param  StoreInterface|string             $store The store, or its ID (for example '01JABCDEF')
     * @return FailureInterface|SuccessInterface Success with a ConfigurationResponseInterface, or Failure with the
     *                                           error
     *
     * @example Discovering a store's AuthZEN endpoints
     * $configuration = $client->authZen()->configuration(store: $storeId)->unwrap();
     *
     * echo $configuration->getAccessEvaluationEndpoint();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function configuration(StoreInterface | string $store): FailureInterface | SuccessInterface;

    /**
     * Ask whether a subject may perform an action on a resource.
     *
     * This is AuthZEN's access evaluation: OpenFGA answers it as a check of the relation named by the action, so
     * `new Action('viewer')` on `new Resource('document', 'roadmap')` asks whether the subject is a viewer of
     * document:roadmap.
     *
     * @param  StoreInterface|string                   $store    The store, or its ID (for example '01JABCDEF')
     * @param  SubjectInterface                        $subject  Who is asking, for example `new Subject('user', 'anne')`
     * @param  ActionInterface                         $action   What they want to do, for example `new Action('viewer')`
     * @param  ResourceInterface                       $resource What they want to do it to, for example
     *                                                           `new Resource('document', 'roadmap')`
     * @param  object|null                             $context  Values for conditions, for example
     *                                                           `(object) ['ip' => '10.0.0.1']`
     * @param  AuthorizationModelInterface|string|null $model    The authorization model, or its ID, or null for the
     *                                                           store's latest model
     * @return FailureInterface|SuccessInterface       Success with an EvaluationResponseInterface, or Failure with the error
     *
     * @example Checking whether Anne can view the roadmap
     * $allowed = $client->authZen()->evaluate(
     *     store: $storeId,
     *     subject: new Subject('user', 'anne'),
     *     action: new Action('viewer'),
     *     resource: new Resource('document', 'roadmap'),
     * )->unwrap()->getDecision();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function evaluate(
        StoreInterface | string $store,
        SubjectInterface $subject,
        ActionInterface $action,
        ResourceInterface $resource,
        ?object $context = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Ask several access questions in one request.
     *
     * The subject, action, resource and context given here are defaults: each evaluation uses them unless it sets
     * its own. The decisions come back in the order of the evaluations. The semantic decides whether the server
     * stops early, for example at the first denial.
     *
     * @param  StoreInterface|string                   $store       The store, or its ID (for example '01JABCDEF')
     * @param  EvaluationItemsInterface                $evaluations The evaluations, each setting only what differs from
     *                                                              the defaults
     * @param  SubjectInterface|null                   $subject     The subject every evaluation uses unless it sets its
     *                                                              own
     * @param  ActionInterface|null                    $action      The action every evaluation uses unless it sets its
     *                                                              own
     * @param  ResourceInterface|null                  $resource    The resource every evaluation uses unless it sets its
     *                                                              own
     * @param  object|null                             $context     Values for conditions every evaluation uses unless it
     *                                                              sets its own
     * @param  EvaluationsSemantic|null                $semantic    How the server proceeds after each decision, or null
     *                                                              for its default of running every evaluation
     * @param  AuthorizationModelInterface|string|null $model       The authorization model, or its ID, or null for the
     *                                                              store's latest model
     * @return FailureInterface|SuccessInterface       Success with an EvaluationsResponseInterface, or Failure with the
     *                                                 error
     *
     * @example Checking what Anne may do with the roadmap
     * $decisions = $client->authZen()->evaluations(
     *     store: $storeId,
     *     evaluations: new EvaluationItems([
     *         new EvaluationItem(action: new Action('viewer')),
     *         new EvaluationItem(action: new Action('editor')),
     *     ]),
     *     subject: new Subject('user', 'anne'),
     *     resource: new Resource('document', 'roadmap'),
     * )->unwrap()->getEvaluations();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function evaluations(
        StoreInterface | string $store,
        EvaluationItemsInterface $evaluations,
        ?SubjectInterface $subject = null,
        ?ActionInterface $action = null,
        ?ResourceInterface $resource = null,
        ?object $context = null,
        ?EvaluationsSemantic $semantic = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Find the actions a subject may perform on a resource.
     *
     * One page is fetched per call. When the page's next token is not empty, pass it as `$pageToken` to fetch the
     * page after it.
     *
     * @param  StoreInterface|string                   $store     The store, or its ID (for example '01JABCDEF')
     * @param  SubjectInterface                        $subject   Who is asking, for example `new Subject('user', 'anne')`
     * @param  ResourceInterface                       $resource  The resource, for example
     *                                                            `new Resource('document', 'roadmap')`
     * @param  object|null                             $context   Values for conditions, for example
     *                                                            `(object) ['ip' => '10.0.0.1']`
     * @param  string|null                             $pageToken The next token of the previous page, or null for the
     *                                                            first page
     * @param  int|null                                $pageLimit The most results the page may hold, from 1 to 1000, or
     *                                                            null for the server's default
     * @param  AuthorizationModelInterface|string|null $model     The authorization model, or its ID, or null for the
     *                                                            store's latest model
     * @return FailureInterface|SuccessInterface       Success with an ActionSearchResponseInterface, or Failure with the
     *                                                 error (a page limit outside 1 to 1000 fails without sending anything)
     *
     * @example Listing what Anne may do with the roadmap
     * $actions = $client->authZen()->searchActions(
     *     store: $storeId,
     *     subject: new Subject('user', 'anne'),
     *     resource: new Resource('document', 'roadmap'),
     * )->unwrap()->getResults();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function searchActions(
        StoreInterface | string $store,
        SubjectInterface $subject,
        ResourceInterface $resource,
        ?object $context = null,
        ?string $pageToken = null,
        ?int $pageLimit = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Find the resources of a type on which a subject may perform an action.
     *
     * One page is fetched per call. When the page's next token is not empty, pass it as `$pageToken` to fetch the
     * page after it.
     *
     * @param  StoreInterface|string                   $store     The store, or its ID (for example '01JABCDEF')
     * @param  SubjectInterface                        $subject   Who is asking, for example `new Subject('user', 'anne')`
     * @param  ActionInterface                         $action    The action, for example `new Action('viewer')`
     * @param  ResourceFilterInterface                 $resource  The type of resource to find, for example
     *                                                            `new ResourceFilter('document')`
     * @param  object|null                             $context   Values for conditions, for example
     *                                                            `(object) ['ip' => '10.0.0.1']`
     * @param  string|null                             $pageToken The next token of the previous page, or null for the
     *                                                            first page
     * @param  int|null                                $pageLimit The most results the page may hold, from 1 to 1000, or
     *                                                            null for the server's default
     * @param  AuthorizationModelInterface|string|null $model     The authorization model, or its ID, or null for the
     *                                                            store's latest model
     * @return FailureInterface|SuccessInterface       Success with a ResourceSearchResponseInterface, or Failure with the
     *                                                 error (a page limit outside 1 to 1000 fails without sending anything)
     *
     * @example Listing the documents Anne can view, 50 at a time
     * $page = $client->authZen()->searchResources(
     *     store: $storeId,
     *     subject: new Subject('user', 'anne'),
     *     action: new Action('viewer'),
     *     resource: new ResourceFilter('document'),
     *     pageLimit: 50,
     * )->unwrap();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function searchResources(
        StoreInterface | string $store,
        SubjectInterface $subject,
        ActionInterface $action,
        ResourceFilterInterface $resource,
        ?object $context = null,
        ?string $pageToken = null,
        ?int $pageLimit = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;

    /**
     * Find the subjects of a type that may perform an action on a resource.
     *
     * One page is fetched per call. When the page's next token is not empty, pass it as `$pageToken` to fetch the
     * page after it.
     *
     * @param  StoreInterface|string                   $store     The store, or its ID (for example '01JABCDEF')
     * @param  ResourceInterface                       $resource  The resource, for example
     *                                                            `new Resource('document', 'roadmap')`
     * @param  ActionInterface                         $action    The action, for example `new Action('viewer')`
     * @param  SubjectFilterInterface                  $subject   The type of subject to find, for example
     *                                                            `new SubjectFilter('user')`
     * @param  object|null                             $context   Values for conditions, for example
     *                                                            `(object) ['ip' => '10.0.0.1']`
     * @param  string|null                             $pageToken The next token of the previous page, or null for the
     *                                                            first page
     * @param  int|null                                $pageLimit The most results the page may hold, from 1 to 1000, or
     *                                                            null for the server's default
     * @param  AuthorizationModelInterface|string|null $model     The authorization model, or its ID, or null for the
     *                                                            store's latest model
     * @return FailureInterface|SuccessInterface       Success with a SubjectSearchResponseInterface, or Failure with the
     *                                                 error (a page limit outside 1 to 1000 fails without sending anything)
     *
     * @example Listing the users who can view the roadmap
     * $viewers = $client->authZen()->searchSubjects(
     *     store: $storeId,
     *     resource: new Resource('document', 'roadmap'),
     *     action: new Action('viewer'),
     *     subject: new SubjectFilter('user'),
     * )->unwrap()->getResults();
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     *
     * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
     */
    public function searchSubjects(
        StoreInterface | string $store,
        ResourceInterface $resource,
        ActionInterface $action,
        SubjectFilterInterface $subject,
        ?object $context = null,
        ?string $pageToken = null,
        ?int $pageLimit = null,
        AuthorizationModelInterface | string | null $model = null,
    ): FailureInterface | SuccessInterface;
}
