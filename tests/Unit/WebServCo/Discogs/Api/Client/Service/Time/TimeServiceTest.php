<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Time;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Service\Time\TimeService;

/**
 * The real clock: the only test of the component that waits, for one millisecond.
 */
#[CoversClass(TimeService::class)]
final class TimeServiceTest extends TestCase
{
    public function testSleepMovesTheClock(): void
    {
        $timeService = new TimeService();

        $before = $timeService->now();
        $timeService->sleep(0.001);

        self::assertGreaterThanOrEqual(0.001, $timeService->now() - $before);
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
