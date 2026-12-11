<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Client\Authorization;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ArrayConfigurationGetter;
use WebServCo\Discogs\Api\Client\Factory\Client\Authorization\ConsumerSettingsFactory;

#[CoversClass(ConsumerSettingsFactory::class)]
final class ConsumerSettingsFactoryTest extends TestCase
{
    /**
     * Only the consumer keys: a project that uses only the application's credentials sets no token.
     */
    public function testSettingsComeFromTheConfiguration(): void
    {
        $consumerSettings = new ConsumerSettingsFactory(
            new ArrayConfigurationGetter([
                'DISCOGS_API_AUTHORIZATION_CONSUMER_KEY' => 'the-key',
                'DISCOGS_API_AUTHORIZATION_CONSUMER_SECRET' => 'the-secret',
            ]),
        )->createConsumerSettings();

        self::assertSame('the-key', $consumerSettings->consumerKey);
        self::assertSame('the-secret', $consumerSettings->consumerSecret);
    }
}
