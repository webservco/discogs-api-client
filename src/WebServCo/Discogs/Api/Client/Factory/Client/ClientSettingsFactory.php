<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Client;

use WebServCo\Configuration\Contract\ConfigurationGetterInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;

final readonly class ClientSettingsFactory
{
    public function __construct(private ConfigurationGetterInterface $configurationGetter)
    {
    }

    public function createClientSettings(): ClientSettings
    {
        return new ClientSettings(
            $this->configurationGetter->getString('DISCOGS_API_URL'),
            $this->configurationGetter->getString('DISCOGS_API_CLIENT_ACCEPT'),
            $this->configurationGetter->getString('DISCOGS_API_CLIENT_USER_AGENT'),
        );
    }
}
