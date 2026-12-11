<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\RateLimit;

use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

interface RateLimiterInterface
{
    public function getRateLimitState(): RateLimitState;

    /**
     * Keeps the time of a request that was sent, and the rate limit headers of its response.
     *
     * @param ?\Psr\Http\Message\ResponseInterface $response null when the request got no response (a client exception)
     */
    public function recordRequest(?ResponseInterface $response): void;

    /**
     * Sleeps as long as the rate limit asks before the next request.
     *
     * @return float the seconds slept
     */
    public function waitBeforeRequest(): float;
}
