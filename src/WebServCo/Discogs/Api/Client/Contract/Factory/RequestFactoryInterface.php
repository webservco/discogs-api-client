<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Factory;

use Psr\Http\Message\RequestInterface;

interface RequestFactoryInterface
{
    /**
     * A GET request with the client headers (`Accept`, an empty `Accept-Encoding`, `User-Agent`), and the
     * `Authorization` header when the factory has credentials.
     */
    public function createGetRequest(string $url): RequestInterface;
}
