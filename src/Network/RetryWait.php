<?php

declare(strict_types=1);

namespace OpenFGA\Network;

/**
 * The time one API request may still spend waiting before it resends refused requests.
 *
 * The API request and every token request made for it draw on the same budget, so a server and an
 * issuer that both refuse requests cannot hold a call for longer than the limit between them.
 * Waits a retry strategy makes after a transport error are not counted.
 *
 * @internal
 */
final class RetryWait
{
    /**
     * The milliseconds waited so far.
     */
    private int $waited = 0;

    /**
     * Start a budget with nothing waited yet.
     *
     * @param float|null $limit The most milliseconds to wait in all (for example 90000.0), or null for no limit
     */
    public function __construct(private readonly ?float $limit)
    {
    }

    /**
     * Take a wait from the budget, when the budget still covers it.
     *
     * With no limit every wait is covered. A limit of 0 covers none, not even a wait of 0.
     *
     * @param  int  $milliseconds The wait before the next retry (for example 30000)
     * @return bool True when the wait may be made, and is now counted; false when it would pass the limit
     */
    public function take(int $milliseconds): bool
    {
        $total = $this->waited + $milliseconds;

        if (null !== $this->limit && (0.0 === $this->limit || $this->limit < $total)) {
            return false;
        }

        $this->waited = $total;

        return true;
    }
}
