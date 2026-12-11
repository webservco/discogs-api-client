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
        $responseFactory = new TestResponseFactory();
        $response = $responseFactory->createResponse(200);
        for ($index = 0; $index < 100; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $rateLimiter->recordRequest($response);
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
        $responseFactory = new TestResponseFactory();
        for ($index = 0; $index < 120; $index += 1) {
            self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
            $timeService->advance(0.5);
            // `used` 0 to 57, and again: Discogs's count drains as the minute goes on.
            $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, $index % 58));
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
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, $limit, $used));

        self::assertEqualsWithDelta($expected, $rateLimiter->waitBeforeRequest(), 0.000001);
        self::assertEqualsWithDelta(60.0 + $expected, $timeService->now(), 0.000001);
    }

    public function testSlotUsesTheFirstCountOfTheMinuteAndTheSendTime(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService, 12.0);
        $rateLimiter->waitBeforeRequest();
        $timeService->advance(38.0);
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 40));
        $rateLimiter->waitBeforeRequest();
        $timeService->advance(0.4);
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));

        self::assertEqualsWithDelta(0.8, $rateLimiter->waitBeforeRequest(), 0.000001);
        self::assertEqualsWithDelta(111.2, $timeService->now(), 0.000001);
    }

    public function testBurstWaitsForTheNextMinuteAndItsSlot(): void
    {
        $timeService = new TestTimeService();
        $logger = new RecordingLogger();
        $rateLimiter = $this->createRateLimiter($timeService, $logger);
        $responseFactory = new TestResponseFactory();
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 0));
        $timeService->advance(30.0);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));

        $this->assertWaitIsLogged($rateLimiter, $logger);
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));
        $nextSlot = (120.0 - $timeService->now()) / 58.0;
        self::assertEqualsWithDelta($nextSlot, $rateLimiter->waitBeforeRequest(), 0.000001);
    }

    public function testFirstCountLateInTheMinuteGivesNoEstimate(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService, 55.0);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));

        self::assertEqualsWithDelta(5.5 + 60.0 / 59.0, $rateLimiter->waitBeforeRequest(), 0.000001);
    }

    public function testSlotThatWouldCrossTheMinuteUsesTheNextMinutesEstimate(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 30));
        $timeService->advance(58.5);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));

        self::assertEqualsWithDelta(2.0 + 60.0 / 58.0, $rateLimiter->waitBeforeRequest(), 0.000001);
    }

    public function testLimitThatChanges(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 24));
        $timeService->advance(1.0);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, 25, 23));

        self::assertSame(2.5, $rateLimiter->waitBeforeRequest());
        self::assertEquals(new RateLimitState(25, 2, 23), $rateLimiter->getRateLimitState());

        $rateLimiter->recordRequest($responseFactory->createResponse(200, 25, 10));
        self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
    }

    public function testResponseWithoutHeadersChangesNothing(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));
        $timeService->advance(0.5);
        $rateLimiter->recordRequest($responseFactory->createResponse(503));

        self::assertEquals(new RateLimitState(self::LIMIT, 2, 58), $rateLimiter->getRateLimitState());
        self::assertEqualsWithDelta(60.0 / 58.0 - 0.5, $rateLimiter->waitBeforeRequest(), 0.000001);
    }

    public function testRequestWithoutResponseChangesNothing(): void
    {
        $timeService = new TestTimeService();
        $rateLimiter = $this->createRateLimiter($timeService);
        $responseFactory = new TestResponseFactory();
        $this->startNextMinute($rateLimiter, $timeService);
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 58));
        $waited = $rateLimiter->waitBeforeRequest();
        self::assertEqualsWithDelta(60.0 / 58.0, $waited, 0.000001);
        $rateLimiter->recordRequest(null);

        self::assertEquals(new RateLimitState(self::LIMIT, 2, 58), $rateLimiter->getRateLimitState());
        self::assertSame(0.0, $rateLimiter->waitBeforeRequest());
        self::assertSame([$waited], $timeService->getSleeps());
    }

    /** @return array<string,array{int,int,float}> */
    public static function provideRemainingCounts(): array
    {
        return [
            'limit 25, leaves 0' => [25, 24, 2.5],
            'limit 25, leaves 1' => [25, 23, 60.0 / 23.0],
            'limit 25, leaves 2' => [25, 22, 0.0],
            'limit 60, a 429: leaves -1' => [self::LIMIT, 60, 1.0],
            'limit 60, leaves 0' => [self::LIMIT, 59, 60.0 / 59.0],
            'limit 60, leaves 1' => [self::LIMIT, 58, 60.0 / 58.0],
            'limit 60, leaves 2' => [self::LIMIT, 57, 0.0],
        ];
    }

    private function startNextMinute(
        HeaderRateLimiter $rateLimiter,
        TestTimeService $timeService,
        float $second = 0.0,
    ): void {
        $responseFactory = new TestResponseFactory();
        $rateLimiter->waitBeforeRequest();
        $rateLimiter->recordRequest($responseFactory->createResponse(200, self::LIMIT, 0));
        $timeService->advance(60.0 + $second);
    }

    private function assertWaitIsLogged(HeaderRateLimiter $rateLimiter, RecordingLogger $logger): void
    {
        $seconds = $rateLimiter->waitBeforeRequest();
        $reason = 'the last response leaves 1 of 60 requests, previous minute count unknown, '
            . 'waiting for the next minute and its slot';
        self::assertEqualsWithDelta(30.5 + 60.0 / 59.0, $seconds, 0.000001);
        self::assertSame([
            [
                'context' => ['reason' => $reason, 'seconds' => $seconds],
                'level' => LogLevel::DEBUG,
                'message' => 'Waiting 31.517 seconds: ' . $reason . '.',
            ],
        ], $logger->getRecords());
    }

    private function createRateLimiter(TestTimeService $timeService, ?RecordingLogger $logger = null): HeaderRateLimiter
    {
        return new HeaderRateLimiter($logger ?? new RecordingLogger(), new RateLimitStateFactory(), $timeService);
    }
}
