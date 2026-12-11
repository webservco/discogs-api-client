<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Client;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

use function rtrim;

final readonly class ClientSettings implements DataTransferInterface
{
    // eg. 'https://api.discogs.com/'
    // @phpcs:ignore SlevomatCodingStandard.Classes.ForbiddenPublicProperty.ForbiddenPublicProperty
    public string $apiUrl;

    public function __construct(
        // eg. 'https://api.discogs.com/'; a '/' is added at the end when it is missing.
        string $apiUrl,
        // eg. 'application/vnd.discogs.v2.discogs+json'
        public string $clientAccept,
        // eg. 'WSC-HC/0.16 +https://github.com/webservco/http-client'
        public string $clientUserAgent,
    ) {
        $this->apiUrl = rtrim($apiUrl, '/') . '/';
    }
}
