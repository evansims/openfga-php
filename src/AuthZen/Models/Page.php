<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The paging details an AuthZEN search returns with its results.
 *
 * An empty next token means there are no more results. The SDK does not fetch further pages for you: pass
 * the next token to the same search when you want the next page.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see PageInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class Page implements PageInterface
{
    public const string OPENAPI_MODEL = 'PageResponse';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string $nextToken The token that fetches the next page, or an empty string on the last page
     * @param int    $count     The number of results in this page
     * @param int    $total     The total number of results, or 0 when the server does not know it
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly string $nextToken = '',
        private readonly int $count = 0,
        private readonly int $total = 0,
    ) {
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
                new SchemaProperty(name: 'next_token', type: 'string', required: false, default: ''),
                new SchemaProperty(name: 'count', type: 'integer', required: false, default: 0),
                new SchemaProperty(name: 'total', type: 'integer', required: false, default: 0),
            ],
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getNextToken(): string
    {
        return $this->nextToken;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getTotal(): int
    {
        return $this->total;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function hasMore(): bool
    {
        return '' !== $this->nextToken;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'next_token' => $this->nextToken,
            'count' => $this->count,
            'total' => $this->total,
        ];
    }
}
