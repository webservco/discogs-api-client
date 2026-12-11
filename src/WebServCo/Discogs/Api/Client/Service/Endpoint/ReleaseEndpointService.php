<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Endpoint;

use Override;
use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\UrlFactoryInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Endpoint\ReleaseEndpointServiceInterface;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;

final readonly class ReleaseEndpointService implements ReleaseEndpointServiceInterface
{
    public function __construct(
        private RateLimitedClientInterface $rateLimitedClient,
        private RequestFactoryInterface $requestFactory,
        private UrlFactoryInterface $urlFactory,
    ) {
    }

    #[Override]
    public function getMarketplaceStatistics(int $releaseId, ?Currency $currency): ResponseInterface
    {
        return $this->rateLimitedClient->sendRequest(
            $this->requestFactory->createGetRequest(
                $this->urlFactory->createMarketplaceStatisticsUrl($releaseId, $currency),
            ),
        );
    }

    #[Override]
    public function getRelease(int $releaseId): ResponseInterface
    {
        return $this->rateLimitedClient->sendRequest(
            $this->requestFactory->createGetRequest($this->urlFactory->createReleaseUrl($releaseId)),
        );
    }
}
