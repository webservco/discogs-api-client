<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Client\Authorization;

use WebServCo\Configuration\Contract\ConfigurationGetterInterface;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\PersonalSettings;

/**
 * A personal access token, made on the Discogs developer settings page.
 */
final readonly class PersonalSettingsFactory
{
    public function __construct(private ConfigurationGetterInterface $configurationGetter)
    {
    }

    public function createPersonalSettings(): PersonalSettings
    {
        return new PersonalSettings(
            $this->configurationGetter->getString('DISCOGS_API_AUTHORIZATION_PERSONAL_ACCESS_TOKEN'),
        );
    }
}
