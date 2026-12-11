<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Tests\Unit\Assets\MinuteCountHttpClient;
use Tests\Unit\Assets\RecordingLogger;
use Tests\Unit\Assets\TestTimeService;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

#[CoversClass(RateLimitedClient::class)]
#[UsesClass(ClientStatistics::class)]
#[UsesClass(HeaderRateLimiter::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
final class RateLimitedClientPacingTest extends TestCase
{
    /** @param list<int> $requestsByMinute */
    #[DataProvider('providePacedRuns')]
    public function testPacingByClockMinute(
        float $startTime,
        int $requests,
        float $duration,
        array $requestsByMinute,
    ): void {
        $timeService = new TestTimeService($startTime);
        $httpClient = new MinuteCountHttpClient($timeService, 0.4);
        $client = $this->createClient($httpClient, $timeService);
        $requestFactory = new RequestFactory();
        $request = $requestFactory->createRequest('GET', 'https://api.discogs.com/releases/1');

        $this->assertSuccessfulRun($client, $request, $requests);
        self::assertEqualsWithDelta($duration, $timeService->now() - $startTime, 0.15);
        self::assertSame($requestsByMinute, $httpClient->getRequestsByMinute());
    }

    public function testFreshClientPacesAfterTrafficInBothMinutes(): void
    {
        $timeService = new TestTimeService();
        $httpClient = new MinuteCountHttpClient($timeService, 0.4);
        $requestFactory = new RequestFactory();
        $request = $requestFactory->createRequest('GET', 'https://api.discogs.com/releases/1');

        // A preceding process left traffic in both buckets when the fresh client started at second 12.126.
        $this->seedMinute($httpClient, $timeService, $request, 0.0, 57);
        $this->seedMinute($httpClient, $timeService, $request, 60.0, 12);
        $timeService->advance(72.126 - $timeService->now());
        $client = $this->createClient($httpClient, $timeService);

        $this->assertSuccessfulRun($client, $request, 109);
        self::assertSame(13, $httpClient->getRequestsByMinute()[1] ?? 0);
        self::assertEqualsWithDelta(159.42, $timeService->now() - 72.126, 0.15);
    }

    /** @return array<string,array{float,int,float,list<int>}> */
    public static function providePacedRuns(): array
    {
        return [
            'dry run 1' => [50.459, 130, 119.06, [24, 58, 48]],
            'dry run 2' => [54.865, 130, 127.07, [13, 58, 58, 1]],
            'long run' => [0.0, 600, 619.77, [59, 58, 58, 58, 58, 58, 58, 58, 58, 58, 19]],
        ];
    }

    private function seedMinute(
        MinuteCountHttpClient $httpClient,
        TestTimeService $timeService,
        RequestInterface $request,
        float $startTime,
        int $requests,
    ): void {
        $timeService->advance($startTime - $timeService->now());
        for ($index = 0; $index < $requests; $index += 1) {
            self::assertSame(200, $httpClient->sendRequest($request)->getStatusCode());
            $timeService->advance(0.6);
        }
    }

    private function createClient(MinuteCountHttpClient $httpClient, TestTimeService $timeService): RateLimitedClient
    {
        $logger = new RecordingLogger();
        $rateLimitStateFactory = new RateLimitStateFactory();
        $rateLimiter = new HeaderRateLimiter($logger, $rateLimitStateFactory, $timeService);

        return new RateLimitedClient($httpClient, $logger, $rateLimiter, $timeService);
    }

    private function assertSuccessfulRun(RateLimitedClient $client, RequestInterface $request, int $requests): void
    {
        for ($index = 0; $index < $requests; $index += 1) {
            self::assertSame(200, $client->sendRequest($request)->getStatusCode());
        }

        $statistics = $client->getStatistics();
        self::assertSame($requests, $statistics->requestCount);
        self::assertSame(0, $statistics->retryCount);
        self::assertSame(0, $statistics->tooManyRequestsCount);
    }
}
