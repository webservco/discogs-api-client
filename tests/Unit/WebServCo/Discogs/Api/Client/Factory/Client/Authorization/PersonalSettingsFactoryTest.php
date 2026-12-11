<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Client\Authorization;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ArrayConfigurationGetter;
use WebServCo\Discogs\Api\Client\Factory\Client\Authorization\PersonalSettingsFactory;

#[CoversClass(PersonalSettingsFactory::class)]
final class PersonalSettingsFactoryTest extends TestCase
{
    /**
     * Only the token: a project that uses a token never has to set the consumer keys.
     */
    public function testSettingsComeFromTheConfiguration(): void
    {
        $personalSettings = new PersonalSettingsFactory(
            new ArrayConfigurationGetter(['DISCOGS_API_AUTHORIZATION_PERSONAL_ACCESS_TOKEN' => 'the-token']),
        )->createPersonalSettings();

        self::assertSame('the-token', $personalSettings->personalAccessToken);
    }
}
