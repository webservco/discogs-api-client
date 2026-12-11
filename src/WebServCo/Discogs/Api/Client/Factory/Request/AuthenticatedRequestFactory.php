<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Request;

use Override;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\DiscogsAuthentication\Contract\AuthorizationServiceInterface;

/**
 * Adds the `Authorization` header that the given service of webservco/discogs-authentication makes.
 */
final class AuthenticatedRequestFactory extends AbstractRequestFactory
{
    public function __construct(
        private readonly AuthorizationServiceInterface $authorizationService,
        RequestFactoryInterface $requestFactory,
        ClientSettings $clientSettings,
    ) {
        parent::__construct($requestFactory, $clientSettings);
    }

    #[Override]
    protected function addAuthenticationHeader(RequestInterface $request): RequestInterface
    {
        $authorizationHeader = $this->authorizationService->createAuthorizationHeader();

        return $request->withHeader($authorizationHeader->key, $authorizationHeader->value);
    }
}
