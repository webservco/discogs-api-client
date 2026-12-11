<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\QueueHttpClient;
use Tests\Unit\Assets\RecordingLogger;
use Tests\Unit\Assets\ResponseSampleFactory;
use WebServCo\Discogs\Api\Client\Factory\Client\RateLimitedClientFactory;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\RateLimit\SlidingWindowRateLimiter;
use WebServCo\Discogs\Api\Client\Service\Time\TimeService;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

/**
 * The client with the real clock: the first request goes at once, so the test does not wait.
 */
#[CoversClass(RateLimitedClientFactory::class)]
#[UsesClass(ClientStatistics::class)]
#[UsesClass(RateLimitedClient::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
#[UsesClass(SlidingWindowRateLimiter::class)]
#[UsesClass(TimeService::class)]
final class RateLimitedClientFactoryTest extends TestCase
{
    public function testClientSendsThroughTheGivenHttpClient(): void
    {
        $response = new ResponseSampleFactory()->createResponse('rate-limit-1');
        $httpClient = new QueueHttpClient([$response]);
        $rateLimitedClient = new RateLimitedClientFactory($httpClient, new RecordingLogger())
            ->createRateLimitedClient();

        self::assertSame(
            $response,
            $rateLimitedClient->sendRequest(
                new RequestFactory()->createRequest('GET', 'https://api.discogs.com/releases/5308512'),
            ),
        );
        self::assertSame(1, $httpClient->getRequestCount());
        self::assertEquals(new ClientStatistics(1, 0, 0, 0.0), $rateLimitedClient->getStatistics());
        self::assertEquals(new RateLimitState(60, 45, 15), $rateLimitedClient->getRateLimitState());
    }
}
