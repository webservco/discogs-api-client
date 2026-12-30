<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Client;

use Fig\Http\Message\StatusCodeInterface;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\RateLimit\RateLimiterInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Time\TimeServiceInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

use function floor;
use function in_array;
use function max;
use function sprintf;

final class RateLimitedClient implements RateLimitedClientInterface
{
    private int $requestCount = 0;

    private readonly RetryAfterDelay $retryAfter;

    private int $retryCount = 0;
    private ?float $retryNotBefore = null;

    private float $secondsWaited = 0.0;

    private int $tooManyRequestsCount = 0;

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly TimeServiceInterface $timeService,
    ) {
        $this->retryAfter = new RetryAfterDelay();
    }

    #[Override]
    public function getRateLimitState(): RateLimitState
    {
        return $this->rateLimiter->getRateLimitState();
    }

    #[Override]
    public function getStatistics(): ClientStatistics
    {
        return new ClientStatistics(
            $this->requestCount,
            $this->retryCount,
            $this->tooManyRequestsCount,
            $this->secondsWaited,
        );
    }

    #[Override]
    public function sendGetRequest(RequestFactoryInterface $requestFactory, string $url): ResponseInterface
    {
        return $this->sendWithRetries(static function () use ($requestFactory, $url): RequestInterface {
            return $requestFactory->createGetRequest($url);
        });
    }

    #[Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        return $this->sendWithRetries(static function () use ($request): RequestInterface {
            return $request;
        });
    }

    /**
     * @param callable():\Psr\Http\Message\RequestInterface $createRequest
     */
    private function sendWithRetries(callable $createRequest): ResponseInterface
    {
        for ($attempt = 1; $attempt < self::MAX_ATTEMPTS; $attempt += 1) {
            $response = $this->tryRequest($createRequest, $attempt);
            if ($response !== null) {
                return $response;
            }
        }

        return $this->sendAttempt($createRequest, self::MAX_ATTEMPTS);
    }

    /**
     * Whether the response is one that is tried again.
     */
    private function isRetried(ResponseInterface $response, int $attempt): bool
    {
        $statusCode = $response->getStatusCode();
        if ($statusCode === StatusCodeInterface::STATUS_TOO_MANY_REQUESTS) {
            $this->logRetry($attempt, 'status 429');

            return true;
        }

        if (in_array($statusCode, self::RETRIED_STATUS_CODES, true)) {
            $this->logRetry($attempt, sprintf('status %d', $statusCode));

            return true;
        }

        return false;
    }

    private function logRetry(int $attempt, string $reason): void
    {
        $this->logger->debug(
            sprintf('Trying the request again after %s (try %d of %d).', $reason, $attempt + 1, self::MAX_ATTEMPTS),
            ['attempt' => $attempt + 1, 'reason' => $reason],
        );
    }

    /**
     * One try: waits as the rate limit asks, sends, and keeps the time and the counts.
     *
     * @param callable():\Psr\Http\Message\RequestInterface $createRequest
     */
    private function sendAttempt(callable $createRequest, int $attempt): ResponseInterface
    {
        $this->waitAfterTooManyRequests();
        $this->secondsWaited += $this->rateLimiter->waitBeforeRequest();
        $request = $createRequest();
        $this->requestCount += 1;
        if ($attempt > 1) {
            $this->retryCount += 1;
        }

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            $this->rateLimiter->recordRequest(null);

            throw $exception;
        }

        $this->rateLimiter->recordRequest($response);
        if ($response->getStatusCode() === StatusCodeInterface::STATUS_TOO_MANY_REQUESTS) {
            $this->tooManyRequestsCount += 1;
            $this->scheduleRateLimitRetry($response, $attempt);
        }

        return $response;
    }

    private function scheduleRateLimitRetry(ResponseInterface $response, int $attempt): void
    {
        $now = $this->timeService->now();
        $delay = $this->retryAfter->read($response->getHeaderLine('Retry-After'), $now)
            ?? $this->getNextMinuteDelay($now);
        if ($attempt + 1 >= self::TOO_MANY_REQUESTS_LONG_DELAY_FROM_TRY) {
            $delay = max($delay, self::TOO_MANY_REQUESTS_LONG_DELAY_SECONDS);
        }

        $this->retryNotBefore = $now + $delay;
    }

    private function getNextMinuteDelay(float $now): float
    {
        $secondsToMinute = (floor($now / self::WINDOW_SECONDS) + 1.0) * self::WINDOW_SECONDS - $now;
        $delay = $secondsToMinute + self::MINUTE_MARGIN_SECONDS;
        $state = $this->rateLimiter->getRateLimitState();
        $limit = $state->limit;
        if ($limit === null || $limit < 1) {
            return max($delay, self::WINDOW_SECONDS);
        }

        // On a 429, the next minute can start with more than the limit left to drain.
        $used = $state->used ?? $limit - ($state->remaining ?? 0);
        $upperBound = max((float) $limit, (float) $used + 1.0);

        return $delay + self::WINDOW_SECONDS * ($upperBound - (float) ($limit - 1)) / $upperBound;
    }

    private function waitAfterTooManyRequests(): void
    {
        if ($this->retryNotBefore === null) {
            return;
        }
        $seconds = $this->retryNotBefore - $this->timeService->now();
        $this->retryNotBefore = null;
        if ($seconds <= 0.0) {
            return;
        }

        $this->sleep($seconds, 'status 429');
    }

    private function sleep(float $seconds, string $reason): void
    {
        $this->logger->debug(
            sprintf('Waiting %.3f seconds: %s.', $seconds, $reason),
            ['reason' => $reason, 'seconds' => $seconds],
        );
        $this->timeService->sleep($seconds);
        $this->secondsWaited += $seconds;
    }

    /**
     * One try that is not the last: null when the request is to be tried again.
     *
     * @param callable():\Psr\Http\Message\RequestInterface $createRequest
     */
    private function tryRequest(callable $createRequest, int $attempt): ?ResponseInterface
    {
        try {
            $response = $this->sendAttempt($createRequest, $attempt);
        } catch (ClientExceptionInterface $exception) {
            if ($exception->getCode() !== self::TIMEOUT_CODE) {
                throw $exception;
            }

            $this->logRetry($attempt, sprintf('client exception %d', $exception->getCode()));

            return null;
        }

        if ($this->isRetried($response, $attempt)) {
            return null;
        }

        return $response;
    }
}
