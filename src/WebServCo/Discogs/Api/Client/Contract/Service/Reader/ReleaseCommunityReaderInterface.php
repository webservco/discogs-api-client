<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Reader;

use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\ReleaseCommunity;

interface ReleaseCommunityReaderInterface
{
    /**
     * @throws \WebServCo\Discogs\Api\Client\Exception\ApiResponseException a value that is missing or of another
     * type, with its key
     * @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
     * @param array<mixed> $release the decoded response of `GET /releases/{release_id}`
     * @phpcs:enable
     */
    public function read(array $release): ReleaseCommunity;
}
