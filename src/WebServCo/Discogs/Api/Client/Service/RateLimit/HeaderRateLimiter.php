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

use function floor;
use function max;
use function min;
use function round;
use function sprintf;

/**
 * Paces by Discogs's count of every request from the IP. Only the previous minute's requests drain during a minute.
 */
final class HeaderRateLimiter implements RateLimiterInterface
{
    private float $countMinuteEnd = 0.0;

    private ?float $countRequestTime = null;

    private ?float $previousMinuteRequests = null;

    private RateLimitState $rateLimitState;

    private ?float $requestTime = null;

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
     * Keep the send time of the request that produced this count, even if a later request has no count.
     */
    #[Override]
    public function recordRequest(?ResponseInterface $response): void
    {
        $state = $response === null
            ? null
            : $this->rateLimitStateFactory->createRateLimitState($response);
        if ($state === null) {
            return;
        }

        $requestTime = $this->requestTime ?? $this->timeService->now();
        $window = RateLimitedClientInterface::WINDOW_SECONDS;
        $minuteEnd = (floor($requestTime / $window) + 1.0) * $window;
        // The first sample can include requests already sent in this minute by another client.
        if ($this->countRequestTime !== null && $this->countMinuteEnd !== $minuteEnd) {
            $this->previousMinuteRequests = $this->estimatePreviousMinuteRequests($state, $minuteEnd - $requestTime);
        }

        $this->countMinuteEnd = $minuteEnd;
        $this->countRequestTime = $requestTime;
        $this->rateLimitState = $state;
    }

    #[Override]
    public function waitBeforeRequest(): float
    {
        $seconds = $this->waitForCapacity();
        $this->requestTime = $this->timeService->now();

        return $seconds;
    }

    private function estimatePreviousMinuteRequests(RateLimitState $state, float $secondsToMinuteEnd): float
    {
        if ($secondsToMinuteEnd <= RateLimitedClientInterface::MINUTE_ESTIMATE_CUTOFF_SECONDS) {
            return 0.0;
        }

        $limit = $state->limit ?? 0;
        $used = $state->used ?? $limit - ($state->remaining ?? $limit);

        $estimate = (float) $used * RateLimitedClientInterface::WINDOW_SECONDS / $secondsToMinuteEnd;

        return min((float) $limit, max(0.0, $estimate));
    }

    private function nextMinuteRequestTime(float $countRequestTime, int $limit, int $used): float
    {
        $window = RateLimitedClientInterface::WINDOW_SECONDS;
        $previousWeight = ($this->countMinuteEnd - $countRequestTime) / $window;
        // The headers are from before the request that produced them, so include that request.
        // Without an estimate, use the whole count as an upper bound on this minute's traffic.
        $endCount = (float) ($used + 1) - ($this->previousMinuteRequests ?? 0.0) * $previousWeight;
        $nextPreviousRequests = min((float) $limit, round($endCount));
        $nextSlot = $nextPreviousRequests > 0.0
            ? $window / $nextPreviousRequests
            : 0.0;

        return $this->countMinuteEnd + RateLimitedClientInterface::MINUTE_MARGIN_SECONDS + $nextSlot;
    }

    private function sleepUntil(float $requestTime, int $remaining, int $limit, bool $crossesMinute): float
    {
        $seconds = $requestTime - $this->timeService->now();
        if ($seconds <= 0.0) {
            return 0.0;
        }

        $estimate = $this->previousMinuteRequests === null
            ? 'previous minute count unknown'
            : sprintf('estimated %.2f from the previous minute', $this->previousMinuteRequests);
        $reason = sprintf(
            'the last response leaves %d of %d requests, %s, %s',
            $remaining,
            $limit,
            $estimate,
            $crossesMinute ? 'waiting for the next minute and its slot' : 'waiting for a slot in the same minute',
        );
        $this->logger->debug(
            sprintf('Waiting %.3f seconds: %s.', $seconds, $reason),
            ['reason' => $reason, 'seconds' => $seconds],
        );
        $this->timeService->sleep($seconds);

        return $seconds;
    }

    private function waitForCapacity(): float
    {
        $limit = $this->rateLimitState->limit;
        $remaining = $this->rateLimitState->remaining;
        $countRequestTime = $this->countRequestTime;
        if (
            $limit === null
            || $remaining === null
            || $countRequestTime === null
            || $remaining - 1 > RateLimitedClientInterface::RESERVE
        ) {
            return 0.0;
        }

        $previousMinuteRequests = $this->previousMinuteRequests ?? 0.0;
        if ($previousMinuteRequests > 0.0) {
            $slot = RateLimitedClientInterface::WINDOW_SECONDS / $previousMinuteRequests;
            $requestTime = $countRequestTime + $slot;
            if ($requestTime < $this->countMinuteEnd) {
                return $this->sleepUntil($requestTime, $remaining - 1, $limit, false);
            }
        }

        $used = $this->rateLimitState->used ?? $limit - $remaining;
        $requestTime = $this->nextMinuteRequestTime($countRequestTime, $limit, $used);

        return $this->sleepUntil($requestTime, $remaining - 1, $limit, true);
    }
}
