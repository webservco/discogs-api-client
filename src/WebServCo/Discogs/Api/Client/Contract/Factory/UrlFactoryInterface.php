<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Factory;

use WebServCo\Discogs\Api\Client\Model\Enum\Currency;

interface UrlFactoryInterface
{
    /**
     * `marketplace/stats/{release_id}`, with `?curr_abbr={currency}` when a currency is given.
     */
    public function createMarketplaceStatisticsUrl(int $releaseId, ?Currency $currency): string;

    /**
     * `releases/{release_id}`.
     */
    public function createReleaseUrl(int $releaseId): string;

    /**
     * `users/{username}`, the username percent-encoded.
     */
    public function createUserUrl(string $username): string;
}
