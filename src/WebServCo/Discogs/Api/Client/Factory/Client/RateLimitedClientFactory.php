<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Client;

use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;
use WebServCo\Discogs\Api\Client\Service\Time\TimeService;

/**
 * One client for all requests of a program: a new client knows no count until its first response, and sends at once
 * until then.
 */
final readonly class RateLimitedClientFactory
{
    public function __construct(private ClientInterface $httpClient, private LoggerInterface $logger)
    {
    }

    public function createRateLimitedClient(): RateLimitedClientInterface
    {
        $timeService = new TimeService();

        return new RateLimitedClient(
            $this->httpClient,
            $this->logger,
            new HeaderRateLimiter($this->logger, new RateLimitStateFactory(), $timeService),
            $timeService,
        );
    }
}
