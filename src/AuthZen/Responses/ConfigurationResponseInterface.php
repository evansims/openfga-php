<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Responses;

use OpenFGA\Responses\ResponseInterface;
use OpenFGA\Schemas\SchemaInterface;

/**
 * A store's AuthZEN configuration: the Policy Decision Point and the endpoints it serves.
 *
 * OpenFGA returns absolute URLs for the store you asked about, ready to hand to an AuthZEN client or gateway. The
 * policy decision point and the access evaluation endpoint are always present; the other endpoints are present
 * when the server advertises them.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ConfigurationResponseInterface extends ResponseInterface
{
    /**
     * Get the schema definition for this response.
     *
     * @return SchemaInterface The schema that validates the response body
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public static function schema(): SchemaInterface;

    /**
     * Get the URL of the access evaluation endpoint.
     *
     * @return string The URL, for example
     *                `https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV/access/v1/evaluation`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getAccessEvaluationEndpoint(): string;

    /**
     * Get the URL of the batch evaluations endpoint.
     *
     * @return string|null The URL, or null when the server does not advertise one
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getAccessEvaluationsEndpoint(): ?string;

    /**
     * Get the capabilities the server supports.
     *
     * @return list<string> The capabilities as URNs, empty when the server lists none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getCapabilities(): array;

    /**
     * Get the identifier of the Policy Decision Point.
     *
     * @return string The PDP identifier, an HTTPS URL such as
     *                `https://fga.example.com/stores/01ARZ3NDEKTSV4RRFFQ69G5FAV`
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getPolicyDecisionPoint(): string;

    /**
     * Get the URL of the action search endpoint.
     *
     * @return string|null The URL, or null when the server does not advertise one
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSearchActionEndpoint(): ?string;

    /**
     * Get the URL of the resource search endpoint.
     *
     * @return string|null The URL, or null when the server does not advertise one
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSearchResourceEndpoint(): ?string;

    /**
     * Get the URL of the subject search endpoint.
     *
     * @return string|null The URL, or null when the server does not advertise one
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSearchSubjectEndpoint(): ?string;

    /**
     * Get the signed metadata the server published.
     *
     * @return string|null The signed metadata JWT, or null when the server publishes none
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getSignedMetadata(): ?string;
}
