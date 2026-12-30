<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Endpoint;

use Override;
use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\UrlFactoryInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Endpoint\CollectionEndpointServiceInterface;

final readonly class CollectionEndpointService implements CollectionEndpointServiceInterface
{
    public function __construct(
        private RateLimitedClientInterface $rateLimitedClient,
        private RequestFactoryInterface $requestFactory,
        private UrlFactoryInterface $urlFactory,
    ) {
    }

    #[Override]
    public function getFields(string $username): ResponseInterface
    {
        return $this->rateLimitedClient->sendGetRequest(
            $this->requestFactory,
            $this->urlFactory->createCollectionFieldsUrl($username),
        );
    }

    #[Override]
    public function getFolders(string $username): ResponseInterface
    {
        return $this->rateLimitedClient->sendGetRequest(
            $this->requestFactory,
            $this->urlFactory->createCollectionFoldersUrl($username),
        );
    }

    #[Override]
    public function getItems(string $username, int $page, int $folderId = 0): ResponseInterface
    {
        return $this->rateLimitedClient->sendGetRequest(
            $this->requestFactory,
            $this->urlFactory->createCollectionItemsUrl($username, $page, $folderId),
        );
    }
}
