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
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\RateLimit\RateLimiterInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Time\TimeServiceInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

use function in_array;
use function sprintf;

final class RateLimitedClient implements RateLimitedClientInterface
{
    private int $requestCount = 0;

    private int $retryCount = 0;

    private float $secondsWaited = 0.0;

    private int $tooManyRequestsCount = 0;

    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly TimeServiceInterface $timeService,
    ) {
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

    /**
     * After the last try: the last response, or the last client exception.
     */
    #[Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        for ($attempt = 1; $attempt < self::MAX_ATTEMPTS; $attempt += 1) {
            $response = $this->tryRequest($request, $attempt);
            if ($response !== null) {
                return $response;
            }
        }

        return $this->sendAttempt($request, self::MAX_ATTEMPTS);
    }

    private function getTooManyRequestsDelay(int $nextAttempt): float
    {
        return $nextAttempt >= self::TOO_MANY_REQUESTS_LONG_DELAY_FROM_TRY
            ? self::TOO_MANY_REQUESTS_LONG_DELAY_SECONDS
            : self::TOO_MANY_REQUESTS_DELAY_SECONDS;
    }

    /**
     * Whether the response is one that is tried again. Sleeps after a 429.
     */
    private function isRetried(ResponseInterface $response, int $attempt): bool
    {
        $statusCode = $response->getStatusCode();
        if ($statusCode === StatusCodeInterface::STATUS_TOO_MANY_REQUESTS) {
            $this->logRetry($attempt, 'status 429');
            $this->sleep($this->getTooManyRequestsDelay($attempt + 1), 'status 429');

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
     */
    private function sendAttempt(RequestInterface $request, int $attempt): ResponseInterface
    {
        $this->secondsWaited += $this->rateLimiter->waitBeforeRequest();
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
        }

        return $response;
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
     */
    private function tryRequest(RequestInterface $request, int $attempt): ?ResponseInterface
    {
        try {
            $response = $this->sendAttempt($request, $attempt);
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
