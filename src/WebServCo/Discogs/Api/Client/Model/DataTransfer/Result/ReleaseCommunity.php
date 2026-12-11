<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

/**
 * The `community` block of `GET /releases/{release_id}`.
 */
final readonly class ReleaseCommunity implements DataTransferInterface
{
    public function __construct(
        // The users who have the release in their collection.
        public int $have,
        // The users who have it in their wantlist.
        public int $want,
        public int $ratingCount,
        // 0.0 when the release has no rating (`ratingCount` 0).
        public float $ratingAverage,
    ) {
    }
}
