<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Authentication;

use LogicException;
use OpenFGA\Authentication\AccessTokenInterface;
use Override;
use Psr\Http\Message\ResponseInterface;

/**
 * An access token of the caller's own that can be serialized, for payloads that name it.
 */
final class ForeignAccessToken implements AccessTokenInterface
{
    #[Override]
    public function __toString(): string
    {
        return 'SECRET-VALUE';
    }

    #[Override]
    public static function fromResponse(
        ResponseInterface $response,
        ?string $expectedIssuer = null,
        ?string $expectedAudience = null,
    ): self {
        throw new LogicException('Not used by these tests.');
    }

    #[Override]
    public function getExpires(): int
    {
        return 4102444800;
    }

    #[Override]
    public function getScope(): ?string
    {
        return null;
    }

    #[Override]
    public function getToken(): string
    {
        return 'SECRET-VALUE';
    }

    #[Override]
    public function isExpired(): bool
    {
        return false;
    }
}
