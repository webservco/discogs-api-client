<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Time;

/**
 * Everything in the component that waits or looks at the time uses this service, so a test can give one that only
 * counts.
 */
interface TimeServiceInterface
{
    /**
     * Seconds, from a clock that never goes back. Only the difference between two values means something.
     */
    public function now(): float;

    /**
     * Does nothing for 0 or less.
     */
    public function sleep(float $seconds): void;
}
