<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Factory\Request\AbstractRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AuthenticatedRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\OAuthRequestFactoryFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\AccessToken;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\ConsumerSettings;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

/**
 * Each request factory signs with the application's secret and the token it was made for.
 */
#[CoversClass(OAuthRequestFactoryFactory::class)]
#[UsesClass(AbstractRequestFactory::class)]
#[UsesClass(AuthenticatedRequestFactory::class)]
#[UsesClass(ClientSettings::class)]
final class OAuthRequestFactoryFactoryTest extends TestCase
{
    public function testEachTokenGetsItsOwnHeader(): void
    {
        $factory = new OAuthRequestFactoryFactory(
            new RequestFactory(),
            new ClientSettings('https://api.discogs.com/', 'application/vnd.discogs.v2.discogs+json', 'test-agent/1.0'),
            new ConsumerSettings('the-key', 'the-secret'),
        );

        $first = $factory->createRequestFactory(new AccessToken('token-1', 'secret-1'))
            ->createGetRequest('https://api.discogs.com/oauth/identity')
            ->getHeaderLine('Authorization');
        $second = $factory->createRequestFactory(new AccessToken('token-2', 'secret-2'))
            ->createGetRequest('https://api.discogs.com/oauth/identity')
            ->getHeaderLine('Authorization');

        self::assertStringStartsWith('OAuth oauth_consumer_key="the-key",', $first);
        self::assertStringContainsString(',oauth_token="token-1",', $first);
        self::assertStringContainsString(',oauth_signature="the-secret&secret-1",', $first);
        self::assertStringContainsString(',oauth_token="token-2",', $second);
        self::assertStringContainsString(',oauth_signature="the-secret&secret-2",', $second);
    }
}
