<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\RateLimit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tests\Unit\Assets\RecordingLogger;
use Tests\Unit\Assets\TestResponseFactory;
use Tests\Unit\Assets\TestTimeService;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;

/**
 * The responses give the rate limit headers as Discogs does: `used` counts the requests before this one, so a response
 * leaves `limit - used - 1`.
 */
#[CoversClass(HeaderRateLimiter::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
final class HeaderRateLimiterTest extends TestCase
{
    private const int LIMIT = 60;

    public function testFirstRequestGoesAtOnce(): void
    {
        $timeService = new TestTimeService();

        self::assertSame(0.0, $this->createRateLimiter($timeService)->waitBeforeRequest());
        self::assertSame([], $timeService->getSleeps());
    }

    public function testNoWaitBeforeTheLimitIsKnown(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        for ($index = 0; $index < 100; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200));
        }

        self::assertEquals(new RateLimitState(null, null, null), $rateLimiter->getRateLimitState());
        self::assertSame([], $timeService->getSleeps());
    }

    /**
     * 120 requests in 60 seconds, each response leaving 2 or more: no count of the own requests is kept, so none waits.
     */
    public function testNoWaitWhileTheCountLeavesMoreThanTheReserve(): void
    {
        $timeService = new TestTimeService();
        $logger = new RecordingLogger();
        $rateLimiter = $this->createRateLimiter($timeService, $logger);
        for ($index = 0; $index < 120; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $timeService->advance(0.5);
            // `used` 0 to 57, and again: Discogs's count drains as the minute goes on.
            $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, self::LIMIT, $index % 58));
        }

        self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
        self::assertSame([], $timeService->getSleeps());
        self::assertSame([], $logger->getRecords());
    }

    #[DataProvider('provideRemainingCounts')]
    public function testLowCountWaitsOneSlot(int $limit, int $used, float $expected): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, $limit, $used));

        self::assertSame($expected, $rateLimiter->waitBeforeRequest());
        self::assertSame($expected, $timeService->now());
    }

    public function testWaitIsLogged(): void
    {
        $logger = new RecordingLogger();
        $rateLimiter = $this->createRateLimiter(new TestTimeService(), $logger);
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, self::LIMIT, 58));
        $rateLimiter->waitBeforeRequest();

        self::assertSame(
            [
                [
                    'context' => [
                        'reason' => 'the last response leaves 1 of 60 requests, from this IP',
                        'seconds' => 1.0,
                    ],
                    'level' => LogLevel::DEBUG,
                    'message' => 'Waiting 1.000 seconds: the last response leaves 1 of 60 requests, from this IP.',
                ],
            ],
            $logger->getRecords(),
        );
    }

    /**
     * The slot follows the limit of the last response.
     */
    public function testLimitThatChanges(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $testResponseFactory = new TestResponseFactory();
        $rateLimiter->recordRequest($testResponseFactory->createResponse(200, self::LIMIT, 58));
        self::assertSame(1.0, $rateLimiter->waitBeforeRequest());
        $rateLimiter->recordRequest($testResponseFactory->createResponse(200, 25, 23));
        self::assertSame(2.4, $rateLimiter->waitBeforeRequest());
        $rateLimiter->recordRequest($testResponseFactory->createResponse(200, 25, 10));
        self::assertSame(0.0, $rateLimiter->waitBeforeRequest());

        self::assertSame([1.0, 2.4], $timeService->getSleeps());
    }

    public function testResponseWithoutHeadersChangesNothing(): void
    {
        $rateLimiter = $this->createRateLimiter(new TestTimeService());
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, self::LIMIT, 58));
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(503));

        self::assertEquals(new RateLimitState(self::LIMIT, 2, 58), $rateLimiter->getRateLimitState());
        self::assertSame(1.0, $rateLimiter->waitBeforeRequest());
    }

    /**
     * A request that got no response (eg. a time out) changes nothing: 120 of them after a count that leaves many go
     * at once; after a count that leaves one, each waits one slot, until a response brings a new count.
     */
    public function testRequestWithoutResponseChangesNothing(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $testResponseFactory = new TestResponseFactory();
        $rateLimiter->recordRequest($testResponseFactory->createResponse(200, self::LIMIT, 0));
        for ($index = 0; $index < 120; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $rateLimiter->recordRequest(null);
        }
        self::assertEquals(new RateLimitState(self::LIMIT, 60, 0), $rateLimiter->getRateLimitState());

        $rateLimiter->recordRequest($testResponseFactory->createResponse(200, self::LIMIT, 58));
        for ($index = 0; $index < 2; $index += 1) {
            self::assertSame(1.0, $rateLimiter->waitBeforeRequest());
            $rateLimiter->recordRequest(null);
        }
        $rateLimiter->recordRequest($testResponseFactory->createResponse(200, self::LIMIT, 30));

        self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
        self::assertSame([1.0, 1.0], $timeService->getSleeps());
    }

    /**
     * @return array<string,array{0:int,1:int,2:float}>
     */
    public static function provideRemainingCounts(): array
    {
        return [
            'limit 25, leaves 0' => [25, 24, 2.4],
            'limit 25, leaves 1' => [25, 23, 2.4],
            'limit 25, leaves 2' => [25, 22, 0.0],
            'limit 60, a 429: leaves -1' => [self::LIMIT, 60, 1.0],
            'limit 60, leaves 0' => [self::LIMIT, 59, 1.0],
            'limit 60, leaves 1' => [self::LIMIT, 58, 1.0],
            'limit 60, leaves 2' => [self::LIMIT, 57, 0.0],
        ];
    }

    private function createRateLimiter(TestTimeService $timeService, ?RecordingLogger $logger = null): HeaderRateLimiter
    {
        return new HeaderRateLimiter($logger ?? new RecordingLogger(), new RateLimitStateFactory(), $timeService);
    }
}
