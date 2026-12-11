<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Request;

use Psr\Http\Message\RequestFactoryInterface as HttpRequestFactoryInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\AccessToken;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\ConsumerSettings;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\OAuthSettings;
use WebServCo\DiscogsAuthentication\Service\Authorization\OAuthService;

/**
 * Request factories for requests on behalf of a user: the application's key and secret, with the user's token.
 */
final readonly class OAuthRequestFactoryFactory
{
    public function __construct(
        private HttpRequestFactoryInterface $requestFactory,
        private ClientSettings $clientSettings,
        private ConsumerSettings $consumerSettings,
    ) {
    }

    public function createRequestFactory(AccessToken $accessToken): RequestFactoryInterface
    {
        return new AuthenticatedRequestFactory(
            new OAuthService(
                new OAuthSettings(
                    $this->consumerSettings->consumerKey,
                    $this->consumerSettings->consumerSecret,
                    $accessToken->token,
                    $accessToken->secret,
                ),
            ),
            $this->requestFactory,
            $this->clientSettings,
        );
    }
}
