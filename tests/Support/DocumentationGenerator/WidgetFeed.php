<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocumentationGenerator;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * Loads the data a widget shows.
 */
final class WidgetFeed
{
    private const int LIMIT = 25;

    private const string TOKEN = 'evaluated-token';

    /**
     * @var list<string>
     */
    public readonly array $tags;

    /**
     * Connect a widget to its data.
     *
     * @param string                                       $url     The address of the data
     * @param array{size?: WidgetSize, title: string}|null $options The options by name, or null
     *                                                              for the defaults
     * @param string                                       $token   The token that opens the feed
     * @param ?string                                      $secret  The secret that signs requests
     * @param int                                          $limit   The most rows to load
     * @param WidgetSize                                   $size    The size to load rows for
     * @param string                                       ...$tags The tags to filter by
     *
     * @throws InvalidArgumentException If the address is empty
     */
    public function __construct(
        public readonly string $url,
        public readonly ?array $options = null,
        #[SensitiveParameter]
        public readonly string $token = self::TOKEN,
        #[SensitiveParameter]
        public readonly ?string $secret = null,
        public readonly int $limit = self::LIMIT,
        public readonly WidgetSize $size = WidgetSize::Small,
        string ...$tags,
    ) {
        if ('' === $url) {
            throw new InvalidArgumentException('The address is empty.');
        }

        $this->tags = array_values($tags);
    }

    /**
     * Load every row again.
     *
     * @example Loading the rows again
     * $feed->reload();
     */
    public function reload(): void
    {
    }
}
