<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Time;

use Override;
use WebServCo\Discogs\Api\Client\Contract\Service\Time\TimeServiceInterface;

use function microtime;
use function round;
use function usleep;

final class TimeService implements TimeServiceInterface
{
    private const float MICROSECONDS_PER_SECOND = 1000000.0;

    #[Override]
    public function now(): float
    {
        return microtime(true);
    }

    #[Override]
    public function sleep(float $seconds): void
    {
        if ($seconds <= 0.0) {
            return;
        }

        usleep((int) round($seconds * self::MICROSECONDS_PER_SECOND));
    }
}
