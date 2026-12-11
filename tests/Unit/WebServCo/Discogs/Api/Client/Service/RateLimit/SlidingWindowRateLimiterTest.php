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
use WebServCo\Discogs\Api\Client\Service\RateLimit\SlidingWindowRateLimiter;

/**
 * The responses give the rate limit headers as Discogs does: `used` counts the requests before this one.
 */
#[CoversClass(SlidingWindowRateLimiter::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
final class SlidingWindowRateLimiterTest extends TestCase
{
    private const int LIMIT = 60;

    public function testFirstRequestGoesAtOnce(): void
    {
        $timeService = new TestTimeService();

        self::assertSame(0.0, $this->createRateLimiter($timeService)->waitBeforeRequest());
        self::assertSame([], $timeService->getSleeps());
    }

    /**
     * 59 requests go at once; the 60th waits until the first is 60.25 seconds old. The first was kept at 0.5 seconds,
     * when its response came.
     */
    public function testWindowAtALimitOf60(): void
    {
        $timeService = new TestTimeService();
        $logger = new RecordingLogger();
        $rateLimiter = $this->createRateLimiter($timeService, $logger);
        $this->sendRequests($rateLimiter, $timeService, 59, self::LIMIT, 0.5);

        self::assertSame(31.25, $rateLimiter->waitBeforeRequest());
        self::assertSame([31.25], $timeService->getSleeps());
        self::assertSame(60.75, $timeService->now());
        self::assertSame(
            [
                [
                    'context' => [
                        'reason' => '59 own requests in the last 60 seconds, at a limit of 60',
                        'seconds' => 31.25,
                    ],
                    'level' => LogLevel::DEBUG,
                    'message' => 'Waiting 31.250 seconds: 59 own requests in the last 60 seconds, at a limit of 60.',
                ],
            ],
            $logger->getRecords(),
        );
    }

    /**
     * Without credentials, Discogs allows 25 requests a minute.
     */
    public function testWindowAtALimitOf25(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $this->sendRequests($rateLimiter, $timeService, 24, 25, 1.0);

        self::assertSame(37.25, $rateLimiter->waitBeforeRequest());
        self::assertSame(61.25, $timeService->now());
    }

    /**
     * 30 requests at a limit of 60, then a response says 25: the window waits until 23 are left, one sleep for each
     * request that leaves it.
     */
    public function testLimitThatChanges(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $this->sendRequests($rateLimiter, $timeService, 29, self::LIMIT, 1.0);
        $timeService->advance(1.0);
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, 25, 24));

        self::assertSame(37.25, $rateLimiter->waitBeforeRequest());
        self::assertSame([31.25, 1.0, 1.0, 1.0, 1.0, 1.0, 1.0], $timeService->getSleeps());
        self::assertSame(67.25, $timeService->now());
    }

    /**
     * Another program used the count of the IP: the own window is not full, but the response leaves `RESERVE` or
     * fewer requests.
     */
    #[DataProvider('provideRemainingCounts')]
    public function testLowRemainingWaitsOneSlot(int $limit, int $used, float $expected): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, $limit, $used));

        self::assertSame($expected, $rateLimiter->waitBeforeRequest());
        self::assertSame($expected, $timeService->now());
    }

    public function testResponseWithoutHeadersChangesNothing(): void
    {
        $rateLimiter = $this->createRateLimiter(new TestTimeService());
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, self::LIMIT, 58));
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(503));

        self::assertEquals(new RateLimitState(self::LIMIT, 2, 58), $rateLimiter->getRateLimitState());
        self::assertSame(1.0, $rateLimiter->waitBeforeRequest());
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
     * A request that got no response (eg. a time out) is kept in the window too.
     */
    public function testRequestWithoutResponseCountsInTheWindow(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $timeService->advance(1.0);
        $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, 25, 0));
        for ($index = 0; $index < 23; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $timeService->advance(1.0);
            $rateLimiter->recordRequest(null);
        }

        self::assertSame(37.25, $rateLimiter->waitBeforeRequest());
    }

    /**
     * @return array<string,array{0:int,1:int,2:float}>
     */
    public static function provideRemainingCounts(): array
    {
        return [
            'limit 25, 1 remaining' => [25, 24, 2.4],
            'limit 60, 0 remaining' => [self::LIMIT, 60, 1.0],
            'limit 60, 2 remaining' => [self::LIMIT, 58, 1.0],
            'limit 60, 3 remaining' => [self::LIMIT, 57, 0.0],
        ];
    }

    private function createRateLimiter(
        TestTimeService $timeService,
        ?RecordingLogger $logger = null,
    ): SlidingWindowRateLimiter {
        return new SlidingWindowRateLimiter(
            $logger ?? new RecordingLogger(),
            new RateLimitStateFactory(),
            $timeService,
        );
    }

    /**
     * Requests that go at once, each response taking the given seconds.
     */
    private function sendRequests(
        SlidingWindowRateLimiter $rateLimiter,
        TestTimeService $timeService,
        int $count,
        int $limit,
        float $secondsPerRequest,
    ): void {
        for ($index = 0; $index < $count; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $timeService->advance($secondsPerRequest);
            $rateLimiter->recordRequest(new TestResponseFactory()->createResponse(200, $limit, $index));
        }
    }
}
