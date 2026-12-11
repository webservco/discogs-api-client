<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Time;

use Override;
use UnexpectedValueException;
use WebServCo\Discogs\Api\Client\Contract\Service\Time\TimeServiceInterface;

use function hrtime;
use function is_int;
use function round;
use function usleep;

final class TimeService implements TimeServiceInterface
{
    private const float MICROSECONDS_PER_SECOND = 1000000.0;
    private const int NANOSECONDS_PER_SECOND = 1000000000;

    #[Override]
    public function now(): float
    {
        $nanoseconds = hrtime(true);
        if (!is_int($nanoseconds)) {
            throw new UnexpectedValueException('The high resolution time is not available.');
        }

        return $nanoseconds / self::NANOSECONDS_PER_SECOND;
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
