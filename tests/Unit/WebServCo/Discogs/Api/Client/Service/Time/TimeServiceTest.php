<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Time;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Service\Time\TimeService;

use function microtime;

/**
 * The real clock: the only test of the component that waits, for one millisecond.
 */
#[CoversClass(TimeService::class)]
final class TimeServiceTest extends TestCase
{
    public function testUsesWallClockTime(): void
    {
        $timeService = new TimeService();
        $before = microtime(true);
        $now = $timeService->now();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual(microtime(true), $now);
    }

    public function testSleepMovesTheClock(): void
    {
        $timeService = new TimeService();

        $before = $timeService->now();
        $timeService->sleep(0.001);

        self::assertGreaterThanOrEqual($before + 0.001, $timeService->now());
    }

    public function testNoSleepForZeroOrLess(): void
    {
        $timeService = new TimeService();

        $before = $timeService->now();
        $timeService->sleep(0.0);
        $timeService->sleep(-60.0);

        self::assertLessThan(1.0, $timeService->now() - $before);
    }
}
