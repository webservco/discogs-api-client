<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Endpoint;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\RateLimitedClientFixture;
use Tests\Unit\Assets\TestClientException;
use Tests\Unit\Assets\TestResponseFactory;
use WebServCo\Data\DataTransferObject\KeyValue\StringString;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AbstractRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AuthenticatedRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\OAuthRequestFactoryFactory;
use WebServCo\Discogs\Api\Client\Factory\Url\UrlFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\Client\RetryAfterDelay;
use WebServCo\Discogs\Api\Client\Service\Endpoint\CollectionEndpointService;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;
use WebServCo\DiscogsAuthentication\Contract\AuthorizationServiceInterface;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\AccessToken;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\ConsumerSettings;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

use function array_fill;
use function sprintf;

#[CoversClass(CollectionEndpointService::class)]
#[CoversClass(RateLimitedClient::class)]
#[CoversClass(UrlFactory::class)]
#[UsesClass(AbstractRequestFactory::class)]
#[UsesClass(AuthenticatedRequestFactory::class)]
#[UsesClass(ClientSettings::class)]
#[UsesClass(HeaderRateLimiter::class)]
#[UsesClass(OAuthRequestFactoryFactory::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
#[UsesClass(RetryAfterDelay::class)]
final class CollectionEndpointServiceTest extends TestCase
{
    private const string BASE = 'https://api.discogs.com/users/a%20b%2Fc/collection/';

    public function testCollectionRequestsShareTheClientAcrossUsers(): void
    {
        $fixture = new RateLimitedClientFixture(array_fill(0, 3, new TestResponseFactory()->createResponse(200)));
        $first = $this->createService($fixture, 'first');
        $second = $this->createService($fixture, 'second');

        $first->getFields('a b/c');
        $second->getFolders('other');
        $first->getItems('a b/c', 3);

        $urls = [];
        foreach ($fixture->getHttpClient()->getRequests() as $index => $request) {
            $urls[] = (string) $request->getUri();
            self::assertSame('GET', $request->getMethod());
            $token = $index === 1
                ? 'second'
                : 'first';
            self::assertStringContainsString(
                sprintf('oauth_token="%s"', $token),
                $request->getHeaderLine('Authorization'),
            );
        }
        self::assertSame([
            self::BASE . 'fields',
            'https://api.discogs.com/users/other/collection/folders',
            self::BASE . 'folders/0/releases?sort=added&sort_order=asc&per_page=100&page=3',
        ], $urls);
    }

    /**
     * A hand-written header records the test clock at signing, even on the last allowed attempt.
     */
    public function testEveryAttemptSignsAfterWaiting(): void
    {
        $factory = new TestResponseFactory();
        $last = $factory->createResponse(401);
        $fixture = new RateLimitedClientFixture([
            $factory->createResponse(429)->withHeader('Retry-After', '5'),
            new TestClientException('Timeout', 28),
            ...array_fill(0, 7, $factory->createResponse(502)),
            $last,
        ], secondsPerRequest: 1.0);

        self::assertSame($last, $this->createTimedService($fixture)->getItems('a b/c', 1, 7));
        $headers = [];
        foreach ($fixture->getHttpClient()->getRequests() as $request) {
            self::assertSame(
                self::BASE . 'folders/7/releases?sort=added&sort_order=asc&per_page=100&page=1',
                (string) $request->getUri(),
            );
            $headers[] = $request->getHeaderLine('Authorization');
        }
        self::assertSame(['0', '6', '7', '8', '9', '10', '11', '12', '13', '14'], $headers);
    }

    private function createTimedService(RateLimitedClientFixture $fixture): CollectionEndpointService
    {
        $settings = $this->createSettings();
        $authorization = self::createStub(AuthorizationServiceInterface::class);
        $authorization->method('createAuthorizationHeader')->willReturnCallback(
            static function () use ($fixture): StringString {
                return new StringString('Authorization', (string) $fixture->getTimeService()->now());
            },
        );

        return new CollectionEndpointService(
            $fixture->getRateLimitedClient(),
            new AuthenticatedRequestFactory($authorization, new RequestFactory(), $settings),
            new UrlFactory($settings),
        );
    }

    private function createService(RateLimitedClientFixture $fixture, string $token): CollectionEndpointService
    {
        $settings = $this->createSettings();
        $factory = new OAuthRequestFactoryFactory(
            new RequestFactory(),
            $settings,
            new ConsumerSettings('key', 'secret'),
        );

        return new CollectionEndpointService(
            $fixture->getRateLimitedClient(),
            $factory->createRequestFactory(new AccessToken($token, 'token-secret')),
            new UrlFactory($settings),
        );
    }

    private function createSettings(): ClientSettings
    {
        return new ClientSettings('https://api.discogs.com/', 'application/vnd.discogs.v2.discogs+json', 'test-agent');
    }
}
