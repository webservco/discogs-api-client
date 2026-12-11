<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Reader;

use Override;
use WebServCo\Discogs\Api\Client\Contract\Service\Reader\ReleaseCommunityReaderInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\ReleaseCommunity;

/**
 * Every real response has the four values, a draft too: a release without a rating has
 * `"rating": {"count": 0, "average": 0.0}`.
 */
final readonly class ReleaseCommunityReader implements ReleaseCommunityReaderInterface
{
    // Decoded JSON holds values of any type.
    // @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint

    public function __construct(private ValueReader $valueReader = new ValueReader())
    {
    }

    /**
     * @param array<mixed> $release
     */
    #[Override]
    public function read(array $release): ReleaseCommunity
    {
        return new ReleaseCommunity(
            $this->valueReader->readInt($release, 'community/have'),
            $this->valueReader->readInt($release, 'community/want'),
            $this->valueReader->readInt($release, 'community/rating/count'),
            $this->valueReader->readNumber($release, 'community/rating/average'),
        );
    }

    // @phpcs:enable
}
