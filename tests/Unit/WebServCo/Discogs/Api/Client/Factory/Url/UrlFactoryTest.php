<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Url;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Factory\Url\UrlFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;

#[CoversClass(UrlFactory::class)]
#[UsesClass(ClientSettings::class)]
#[UsesClass(Currency::class)]
final class UrlFactoryTest extends TestCase
{
    public function testInvalidCollectionPage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createUrlFactory()->createCollectionItemsUrl('example', 0);
    }

    public function testInvalidCollectionFolder(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createUrlFactory()->createCollectionItemsUrl('example', 1, -1);
    }

    public function testReleaseUrl(): void
    {
        self::assertSame(
            'https://api.discogs.com/releases/249504',
            $this->createUrlFactory()->createReleaseUrl(249504),
        );
    }

    public function testMarketplaceStatisticsUrlWithCurrency(): void
    {
        self::assertSame(
            'https://api.discogs.com/marketplace/stats/249504?curr_abbr=EUR',
            $this->createUrlFactory()->createMarketplaceStatisticsUrl(249504, Currency::EUR),
        );
    }

    public function testMarketplaceStatisticsUrlWithoutCurrency(): void
    {
        self::assertSame(
            'https://api.discogs.com/marketplace/stats/249504',
            $this->createUrlFactory()->createMarketplaceStatisticsUrl(249504, null),
        );
    }

    public function testUserUrlEncodesTheUsername(): void
    {
        $urlFactory = $this->createUrlFactory();

        self::assertSame('https://api.discogs.com/users/example-user', $urlFactory->createUserUrl('example-user'));
        self::assertSame('https://api.discogs.com/users/a%20b%2Fc%3F', $urlFactory->createUserUrl('a b/c?'));
    }

    public function testApiUrlWithoutSlash(): void
    {
        $urlFactory = new UrlFactory(
            new ClientSettings('https://api.example.com', 'application/vnd.discogs.v2.discogs+json', 'test-agent/1.0'),
        );

        self::assertSame('https://api.example.com/releases/249504', $urlFactory->createReleaseUrl(249504));
        self::assertSame(
            'https://api.example.com/marketplace/stats/249504?curr_abbr=USD',
            $urlFactory->createMarketplaceStatisticsUrl(249504, Currency::USD),
        );
        self::assertSame('https://api.example.com/users/example-user', $urlFactory->createUserUrl('example-user'));
    }

    private function createUrlFactory(): UrlFactory
    {
        return new UrlFactory(
            new ClientSettings('https://api.discogs.com/', 'application/vnd.discogs.v2.discogs+json', 'test-agent/1.0'),
        );
    }
}
