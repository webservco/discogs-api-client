<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Client\Authorization;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ArrayConfigurationGetter;
use WebServCo\Discogs\Api\Client\Factory\Client\Authorization\OAuthSettingsFactory;

#[CoversClass(OAuthSettingsFactory::class)]
final class OAuthSettingsFactoryTest extends TestCase
{
    public function testSettingsComeFromTheConfiguration(): void
    {
        $oAuthSettings = new OAuthSettingsFactory(
            new ArrayConfigurationGetter([
                'DISCOGS_API_AUTHORIZATION_CONSUMER_KEY' => 'the-key',
                'DISCOGS_API_AUTHORIZATION_CONSUMER_SECRET' => 'the-secret',
                'DISCOGS_API_AUTHORIZATION_OAUTH_TOKEN' => 'the-token',
                'DISCOGS_API_AUTHORIZATION_OAUTH_TOKEN_SECRET' => 'the-token-secret',
            ]),
        )->createOAuthSettings();

        self::assertSame('the-key', $oAuthSettings->consumerKey);
        self::assertSame('the-secret', $oAuthSettings->consumerSecret);
        self::assertSame('the-token', $oAuthSettings->oauthToken);
        self::assertSame('the-token-secret', $oAuthSettings->oauthTokenSecret);
    }
}
