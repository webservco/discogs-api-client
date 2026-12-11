<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

/**
 * The rate limit headers of one response. Discogs gives the values from before the request it answers.
 *
 * All null before the first response with the headers.
 */
final readonly class RateLimitState implements DataTransferInterface
{
    public function __construct(
        // X-Discogs-Ratelimit: the requests allowed in a moving window of 60 seconds.
        public ?int $limit,
        // X-Discogs-Ratelimit-Remaining
        public ?int $remaining,
        // X-Discogs-Ratelimit-Used
        public ?int $used,
    ) {
    }
}
