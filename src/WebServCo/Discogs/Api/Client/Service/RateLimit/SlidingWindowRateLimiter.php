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

use function array_shift;
use function count;
use function sprintf;

/**
 * Keeps the times of its own requests of the last `WINDOW_SECONDS`, and waits when `limit - RESERVE` of them are in
 * the window. Another program can send from the same IP, and Discogs counts all requests of one IP together: so when
 * the window does not wait, but the last response says that `RESERVE` or fewer remain, it waits
 * `WINDOW_SECONDS / limit`.
 */
final class SlidingWindowRateLimiter implements RateLimiterInterface
{
    private RateLimitState $rateLimitState;

    /**
     * The times of the own requests, the oldest first: when the response came, or the error.
     *
     * @var list<float>
     */
    private array $requestTimes = [];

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

    #[Override]
    public function recordRequest(?ResponseInterface $response): void
    {
        $this->requestTimes[] = $this->timeService->now();

        if ($response === null) {
            return;
        }

        $this->rateLimitState = $this->rateLimitStateFactory->createRateLimitState($response) ?? $this->rateLimitState;
    }

    #[Override]
    public function waitBeforeRequest(): float
    {
        $seconds = $this->waitForWindow();
        if ($seconds > 0.0) {
            return $seconds;
        }

        return $this->waitForRemaining();
    }

    private function dropExpiredRequestTimes(float $now): void
    {
        while ($this->requestTimes !== []) {
            if ($now - $this->requestTimes[0] <= RateLimitedClientInterface::WINDOW_SECONDS) {
                return;
            }

            array_shift($this->requestTimes);
        }
    }

    /**
     * Drops the times older than `WINDOW_SECONDS`, and gives the seconds until the oldest one left is that old, plus
     * `MARGIN_SECONDS`, when the window is full; else 0.
     */
    private function getWindowDelay(int $limit): float
    {
        $now = $this->timeService->now();
        $this->dropExpiredRequestTimes($now);

        if ($this->requestTimes === [] || count($this->requestTimes) < $limit - RateLimitedClientInterface::RESERVE) {
            return 0.0;
        }

        return $this->requestTimes[0] + RateLimitedClientInterface::WINDOW_SECONDS
            + RateLimitedClientInterface::MARGIN_SECONDS - $now;
    }

    private function sleep(float $seconds, string $reason): void
    {
        $this->logger->debug(
            sprintf('Waiting %.3f seconds: %s.', $seconds, $reason),
            ['reason' => $reason, 'seconds' => $seconds],
        );
        $this->timeService->sleep($seconds);
    }

    private function waitForRemaining(): float
    {
        $limit = $this->rateLimitState->limit;
        $remaining = $this->rateLimitState->remaining;
        if ($limit === null || $remaining === null || $remaining - 1 > RateLimitedClientInterface::RESERVE) {
            return 0.0;
        }

        $seconds = RateLimitedClientInterface::WINDOW_SECONDS / (float) $limit;
        $this->sleep(
            $seconds,
            sprintf('the last response leaves %d of %d requests, from this IP', $remaining - 1, $limit),
        );

        return $seconds;
    }

    private function waitForWindow(): float
    {
        $limit = $this->rateLimitState->limit;
        if ($limit === null) {
            return 0.0;
        }

        $waited = 0.0;
        $seconds = $this->getWindowDelay($limit);
        while ($seconds > 0.0) {
            $this->sleep(
                $seconds,
                sprintf(
                    '%d own requests in the last %.0f seconds, at a limit of %d',
                    count($this->requestTimes),
                    RateLimitedClientInterface::WINDOW_SECONDS,
                    $limit,
                ),
            );
            $waited += $seconds;
            $seconds = $this->getWindowDelay($limit);
        }

        return $waited;
    }
}
