<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\RateLimit;

use Override;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\RateLimit\RateLimiterInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Time\TimeServiceInterface;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

use function sprintf;

/**
 * Paces by Discogs's count only: the rate limit headers of the last response that had them. Discogs counts every
 * request from the IP, whatever program sends it, and only its count sees them all: so no count of the own requests is
 * kept. When the last count leaves `RESERVE` or fewer requests, it waits one slot, `WINDOW_SECONDS / limit`.
 */
final class HeaderRateLimiter implements RateLimiterInterface
{
    private RateLimitState $rateLimitState;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly RateLimitStateFactory $rateLimitStateFactory,
        private readonly TimeServiceInterface $timeService,
    ) {
        $this->rateLimitState = new RateLimitState(null, null, null);
    }

    #[Override]
    public function getRateLimitState(): RateLimitState
    {
        return $this->rateLimitState;
    }

    /**
     * A response without the headers, or a request without a response, changes nothing.
     */
    #[Override]
    public function recordRequest(?ResponseInterface $response): void
    {
        if ($response === null) {
            return;
        }

        $this->rateLimitState = $this->rateLimitStateFactory->createRateLimitState($response) ?? $this->rateLimitState;
    }

    /**
     * The values of the headers are from before the request they answer: so the last response leaves `remaining - 1`.
     */
    #[Override]
    public function waitBeforeRequest(): float
    {
        $limit = $this->rateLimitState->limit;
        $remaining = $this->rateLimitState->remaining;
        if ($limit === null || $remaining === null || $remaining - 1 > RateLimitedClientInterface::RESERVE) {
            return 0.0;
        }

        $seconds = RateLimitedClientInterface::WINDOW_SECONDS / (float) $limit;
        $reason = sprintf('the last response leaves %d of %d requests, from this IP', $remaining - 1, $limit);
        $this->logger->debug(
            sprintf('Waiting %.3f seconds: %s.', $seconds, $reason),
            ['reason' => $reason, 'seconds' => $seconds],
        );
        $this->timeService->sleep($seconds);

        return $seconds;
    }
}
