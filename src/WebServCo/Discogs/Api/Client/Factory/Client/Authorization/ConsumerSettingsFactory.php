<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Client\Authorization;

use WebServCo\Configuration\Contract\ConfigurationGetterInterface;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\ConsumerSettings;

/**
 * The application's consumer key and secret: for requests as the application, and for OAuth.
 */
final readonly class ConsumerSettingsFactory
{
    public function __construct(private ConfigurationGetterInterface $configurationGetter)
    {
    }

    public function createConsumerSettings(): ConsumerSettings
    {
        return new ConsumerSettings(
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_CONSUMER_KEY'),
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_CONSUMER_SECRET'),
        );
    }
}
