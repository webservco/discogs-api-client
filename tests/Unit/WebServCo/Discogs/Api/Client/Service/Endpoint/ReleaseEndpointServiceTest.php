<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Endpoint;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\RateLimitedClientFixture;
use Tests\Unit\Assets\ResponseSampleFactory;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AbstractRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AuthenticatedRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Url\UrlFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\Endpoint\ReleaseEndpointService;
use WebServCo\Discogs\Api\Client\Service\RateLimit\SlidingWindowRateLimiter;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\PersonalSettings;
use WebServCo\DiscogsAuthentication\Service\Authorization\PersonalService;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

#[CoversClass(ReleaseEndpointService::class)]
#[UsesClass(AbstractRequestFactory::class)]
#[UsesClass(AuthenticatedRequestFactory::class)]
#[UsesClass(ClientSettings::class)]
#[UsesClass(Currency::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitedClient::class)]
#[UsesClass(RateLimitStateFactory::class)]
#[UsesClass(SlidingWindowRateLimiter::class)]
#[UsesClass(UrlFactory::class)]
final class ReleaseEndpointServiceTest extends TestCase
{
    public function testReleaseRequest(): void
    {
        $response = new ResponseSampleFactory()->createResponse('rate-limit-1');
        $fixture = new RateLimitedClientFixture([$response]);

        self::assertSame($response, $this->createService($fixture)->getRelease(5308512));
        $request = $fixture->getHttpClient()->getLastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://api.discogs.com/releases/5308512', (string) $request->getUri());
        self::assertSame('Discogs token=the-token', $request->getHeaderLine('Authorization'));
        self::assertSame('test-agent/1.0', $request->getHeaderLine('User-Agent'));
    }

    public function testMarketplaceStatisticsRequestWithCurrency(): void
    {
        $fixture = new RateLimitedClientFixture([new ResponseSampleFactory()->createResponse('rate-limit-1')]);
        $this->createService($fixture)->getMarketplaceStatistics(2144318, Currency::EUR);

        self::assertSame(
            'https://api.discogs.com/marketplace/stats/2144318?curr_abbr=EUR',
            (string) $fixture->getHttpClient()->getLastRequest()->getUri(),
        );
    }

    public function testMarketplaceStatisticsRequestWithoutCurrency(): void
    {
        $fixture = new RateLimitedClientFixture([new ResponseSampleFactory()->createResponse('rate-limit-1')]);
        $this->createService($fixture)->getMarketplaceStatistics(2144318, null);

        self::assertSame(
            'https://api.discogs.com/marketplace/stats/2144318',
            (string) $fixture->getHttpClient()->getLastRequest()->getUri(),
        );
    }

    /**
     * Whatever its status.
     */
    public function testResponseIsReturnedAsItIs(): void
    {
        $response = new ResponseSampleFactory()->createResponse('not-found-999999999');
        $fixture = new RateLimitedClientFixture([$response]);

        self::assertSame($response, $this->createService($fixture)->getRelease(999999999));
    }

    private function createService(RateLimitedClientFixture $fixture): ReleaseEndpointService
    {
        $clientSettings = new ClientSettings(
            'https://api.discogs.com/',
            'application/vnd.discogs.v2.discogs+json',
            'test-agent/1.0',
        );

        return new ReleaseEndpointService(
            $fixture->getRateLimitedClient(),
            new AuthenticatedRequestFactory(
                new PersonalService(new PersonalSettings('the-token')),
                new RequestFactory(),
                $clientSettings,
            ),
            new UrlFactory($clientSettings),
        );
    }
}
