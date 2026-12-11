<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use Override;
use WebServCo\Discogs\Api\Client\Contract\Service\Time\TimeServiceInterface;

/**
 * A clock that moves only when told: `sleep()` adds to it, and keeps what was asked.
 */
final class TestTimeService implements TimeServiceInterface
{
    /**
     * @var array<int,float>
     */
    private array $sleeps = [];

    public function __construct(private float $now = 0.0)
    {
    }

    public function advance(float $seconds): void
    {
        $this->now += $seconds;
    }

    /**
     * @return array<int,float>
     */
    public function getSleeps(): array
    {
        return $this->sleeps;
    }

    #[Override]
    public function now(): float
    {
        return $this->now;
    }

    #[Override]
    public function sleep(float $seconds): void
    {
        $this->sleeps[] = $seconds;
        $this->now += $seconds;
    }
}
