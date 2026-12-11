<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Endpoint;

use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;

/**
 * Each method sends its request through the rate-limited client, and returns the response whatever its status. When
 * the request gets no response, the client exception (`Psr\Http\Client\ClientExceptionInterface`) is thrown.
 */
interface ReleaseEndpointServiceInterface
{
    /**
     * `GET /marketplace/stats/{release_id}`, with `curr_abbr` when a currency is given.
     */
    public function getMarketplaceStatistics(int $releaseId, ?Currency $currency): ResponseInterface;

    /**
     * `GET /releases/{release_id}`.
     */
    public function getRelease(int $releaseId): ResponseInterface;
}
