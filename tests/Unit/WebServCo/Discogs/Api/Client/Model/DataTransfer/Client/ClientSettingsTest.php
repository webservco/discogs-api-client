<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Model\DataTransfer\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;

#[CoversClass(ClientSettings::class)]
final class ClientSettingsTest extends TestCase
{
    #[DataProvider('provideApiUrls')]
    public function testApiUrlEndsWithOneSlash(string $apiUrl): void
    {
        $clientSettings = new ClientSettings($apiUrl, 'application/vnd.discogs.v2.discogs+json', 'test-agent/1.0');

        self::assertSame('https://api.discogs.com/', $clientSettings->apiUrl);
        self::assertSame('application/vnd.discogs.v2.discogs+json', $clientSettings->clientAccept);
        self::assertSame('test-agent/1.0', $clientSettings->clientUserAgent);
    }

    /**
     * @return array<string,array{0:string}>
     */
    public static function provideApiUrls(): array
    {
        return [
            'more than one slash' => ['https://api.discogs.com//'],
            'no slash' => ['https://api.discogs.com'],
            'one slash' => ['https://api.discogs.com/'],
        ];
    }
}
