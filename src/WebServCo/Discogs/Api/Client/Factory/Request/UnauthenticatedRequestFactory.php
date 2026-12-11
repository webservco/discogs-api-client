<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Request;

use Override;
use Psr\Http\Message\RequestInterface;

/**
 * Requests without credentials: Discogs gives them a lower rate limit.
 */
final class UnauthenticatedRequestFactory extends AbstractRequestFactory
{
    #[Override]
    protected function addAuthenticationHeader(RequestInterface $request): RequestInterface
    {
        // No authentication. Nothing to do.
        return $request;
    }
}
