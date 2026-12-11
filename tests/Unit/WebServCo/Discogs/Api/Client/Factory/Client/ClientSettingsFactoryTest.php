<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Client;

use OutOfBoundsException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ArrayConfigurationGetter;
use WebServCo\Discogs\Api\Client\Factory\Client\ClientSettingsFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;

#[CoversClass(ClientSettingsFactory::class)]
#[UsesClass(ClientSettings::class)]
final class ClientSettingsFactoryTest extends TestCase
{
    public function testSettingsComeFromTheConfiguration(): void
    {
        $clientSettings = new ClientSettingsFactory(
            new ArrayConfigurationGetter([
                'DISCOGS_API_CLIENT_ACCEPT' => 'application/vnd.discogs.v2.discogs+json',
                'DISCOGS_API_CLIENT_USER_AGENT' => 'test-agent/1.0',
                'DISCOGS_API_URL' => 'https://api.discogs.com',
            ]),
        )->createClientSettings();

        self::assertSame('https://api.discogs.com/', $clientSettings->apiUrl);
        self::assertSame('application/vnd.discogs.v2.discogs+json', $clientSettings->clientAccept);
        self::assertSame('test-agent/1.0', $clientSettings->clientUserAgent);
    }

    public function testMissingKeyFails(): void
    {
        $this->expectException(OutOfBoundsException::class);
        $this->expectExceptionMessageIs('Configuration key "DISCOGS_API_URL" does not exist.');

        new ClientSettingsFactory(
            new ArrayConfigurationGetter([
                'DISCOGS_API_CLIENT_ACCEPT' => 'application/vnd.discogs.v2.discogs+json',
                'DISCOGS_API_CLIENT_USER_AGENT' => 'test-agent/1.0',
            ]),
        )->createClientSettings();
    }
}
