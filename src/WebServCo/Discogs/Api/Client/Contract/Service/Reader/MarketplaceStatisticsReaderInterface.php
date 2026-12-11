<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Reader;

use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\MarketplaceStatistics;

interface MarketplaceStatisticsReaderInterface
{
    /**
     * @throws \WebServCo\Discogs\Api\Client\Exception\ApiResponseException a value that is missing or of another
     * type, with its key
     * @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
     * @param array<mixed> $statistics the decoded response of `GET /marketplace/stats/{release_id}`
     * @phpcs:enable
     */
    public function read(array $statistics): MarketplaceStatistics;
}
