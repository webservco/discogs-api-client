<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Url;

use Override;
use WebServCo\Discogs\Api\Client\Contract\Factory\UrlFactoryInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;

use function rawurlencode;
use function sprintf;

final readonly class UrlFactory implements UrlFactoryInterface
{
    public function __construct(private ClientSettings $clientSettings)
    {
    }

    #[Override]
    public function createMarketplaceStatisticsUrl(int $releaseId, ?Currency $currency): string
    {
        $url = sprintf('%smarketplace/stats/%d', $this->clientSettings->apiUrl, $releaseId);
        if ($currency === null) {
            return $url;
        }

        return sprintf('%s?curr_abbr=%s', $url, $currency->value);
    }

    #[Override]
    public function createReleaseUrl(int $releaseId): string
    {
        return sprintf('%sreleases/%d', $this->clientSettings->apiUrl, $releaseId);
    }

    #[Override]
    public function createUserUrl(string $username): string
    {
        return sprintf('%susers/%s', $this->clientSettings->apiUrl, rawurlencode($username));
    }
}
