<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

/**
 * `GET /marketplace/stats/{release_id}`.
 */
final readonly class MarketplaceStatistics implements DataTransferInterface
{
    public function __construct(
        // 0 when nothing is for sale. Null as the documentation has it, for nothing for sale or blocked from sale.
        public ?int $numForSale,
        // The lowest price of the copies for sale. Null when nothing is for sale.
        public ?Price $lowestPrice,
        public bool $blockedFromSale,
    ) {
    }
}
