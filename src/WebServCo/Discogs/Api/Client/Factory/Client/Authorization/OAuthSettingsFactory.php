<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Client\Authorization;

use WebServCo\Configuration\Contract\ConfigurationGetterInterface;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\OAuthSettings;

/**
 * The application's consumer key and secret, with one user's OAuth token and token secret from the configuration.
 */
final readonly class OAuthSettingsFactory
{
    public function __construct(private ConfigurationGetterInterface $configurationGetter)
    {
    }

    public function createOAuthSettings(): OAuthSettings
    {
        return new OAuthSettings(
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_CONSUMER_KEY'),
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_CONSUMER_SECRET'),
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_OAUTH_TOKEN'),
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_OAUTH_TOKEN_SECRET'),
        );
    }
}
