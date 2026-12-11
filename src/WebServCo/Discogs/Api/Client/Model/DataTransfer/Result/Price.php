<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

final readonly class Price implements DataTransferInterface
{
    public function __construct(
        public float $value,
        // As Discogs writes it: the `curr_abbr` of the request, or without it the currency of the account.
        public string $currency,
    ) {
    }
}
