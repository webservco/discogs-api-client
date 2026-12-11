<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Reader;

use Override;
use WebServCo\Discogs\Api\Client\Contract\Service\Reader\MarketplaceStatisticsReaderInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\MarketplaceStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\Price;

/**
 * Real responses have all three keys: `{"num_for_sale": 0, "lowest_price": null, "blocked_from_sale": false}` when
 * nothing is for sale. The documentation has `num_for_sale` null then: a null or a missing `num_for_sale` is read as
 * null, and a missing `lowest_price` as no price.
 */
final readonly class MarketplaceStatisticsReader implements MarketplaceStatisticsReaderInterface
{
    // Decoded JSON holds values of any type.
    // @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint

    public function __construct(private ValueReader $valueReader = new ValueReader())
    {
    }

    /**
     * @param array<mixed> $statistics
     */
    #[Override]
    public function read(array $statistics): MarketplaceStatistics
    {
        return new MarketplaceStatistics(
            $this->valueReader->readNullableInt($statistics, 'num_for_sale'),
            $this->readLowestPrice($statistics),
            $this->valueReader->readBoolean($statistics, 'blocked_from_sale'),
        );
    }

    /**
     * @param array<mixed> $statistics
     */
    private function readLowestPrice(array $statistics): ?Price
    {
        if (($statistics['lowest_price'] ?? null) === null) {
            return null;
        }

        return new Price(
            $this->valueReader->readNumber($statistics, 'lowest_price/value'),
            $this->valueReader->readNonEmptyString($statistics, 'lowest_price/currency'),
        );
    }

    // @phpcs:enable
}
