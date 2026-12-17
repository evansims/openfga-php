<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use OpenFGA\Requests\RequestInterface;

/**
 * Reads a store's AuthZEN configuration: the Policy Decision Point and the endpoints it serves.
 *
 * This is AuthZEN's PDP metadata discovery. OpenFGA serves it per store, so the endpoints it returns are absolute
 * URLs for that store. Use it to point an AuthZEN client or gateway at OpenFGA without hard-coding its URLs.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 * @see https://openfga.dev/docs/interacting/authzen OpenFGA AuthZEN support
 */
interface ConfigurationRequestInterface extends RequestInterface
{
    /**
     * Get the store whose configuration to read.
     *
     * @return string The store ID
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function getStore(): string;
}
