<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Endpoint;

use Psr\Http\Message\ResponseInterface;

interface CollectionEndpointServiceInterface
{
    public function getFields(string $username): ResponseInterface;

    public function getFolders(string $username): ResponseInterface;

    /**
     * Oldest additions first, 100 per page. Folder 0 includes every copy.
     */
    public function getItems(string $username, int $page, int $folderId = 0): ResponseInterface;
}
