<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

/**
 * The rate-limited client with the real rate limiter, a test clock, a logger that keeps what is logged, and an HTTP
 * client that answers from a list.
 */
final readonly class RateLimitedClientFixture
{
    private QueueHttpClient $httpClient;

    private RecordingLogger $logger;

    private RateLimitedClient $rateLimitedClient;

    private TestTimeService $timeService;

    /**
     * @param array<int,\Psr\Http\Client\ClientExceptionInterface|\Psr\Http\Message\ResponseInterface> $queue
     * @param float $secondsPerRequest the time each response takes
     */
    public function __construct(array $queue, float $secondsPerRequest = 0.0, float $startTime = 0.0)
    {
        $this->timeService = new TestTimeService($startTime);
        $this->logger = new RecordingLogger();
        $this->httpClient = new QueueHttpClient($queue, $this->timeService, $secondsPerRequest);
        $this->rateLimitedClient = new RateLimitedClient(
            $this->httpClient,
            $this->logger,
            new HeaderRateLimiter($this->logger, new RateLimitStateFactory(), $this->timeService),
            $this->timeService,
        );
    }

    public function getHttpClient(): QueueHttpClient
    {
        return $this->httpClient;
    }

    public function getLogger(): RecordingLogger
    {
        return $this->logger;
    }

    public function getRateLimitedClient(): RateLimitedClient
    {
        return $this->rateLimitedClient;
    }

    public function getTimeService(): TestTimeService
    {
        return $this->timeService;
    }

    public function sendRequest(): ResponseInterface
    {
        $requestFactory = new RequestFactory();

        return $this->rateLimitedClient->sendRequest(
            $requestFactory->createRequest('GET', 'https://api.discogs.com/releases/249504'),
        );
    }
}
