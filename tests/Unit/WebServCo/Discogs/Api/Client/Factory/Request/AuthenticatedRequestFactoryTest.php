<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use WebServCo\Discogs\Api\Client\Factory\Request\AbstractRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AuthenticatedRequestFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\DiscogsAuthentication\Contract\AuthorizationServiceInterface;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\ConsumerSettings;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\OAuthSettings;
use WebServCo\DiscogsAuthentication\Model\DataTransfer\PersonalSettings;
use WebServCo\DiscogsAuthentication\Service\Authorization\ConsumerService;
use WebServCo\DiscogsAuthentication\Service\Authorization\OAuthService;
use WebServCo\DiscogsAuthentication\Service\Authorization\PersonalService;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

/**
 * Discogs reads credentials only from `Authorization: <scheme> <credentials>`. A header named after the scheme is
 * ignored.
 *
 * The header services are the real ones of `webservco/discogs-authentication`. PHPUnit accepts only classes of this
 * package in #[CoversClass] and #[UsesClass], so they aren't listed.
 */
#[CoversClass(AbstractRequestFactory::class)]
#[CoversClass(AuthenticatedRequestFactory::class)]
#[UsesClass(ClientSettings::class)]
final class AuthenticatedRequestFactoryTest extends TestCase
{
    public function testConsumerCredentialsGoInTheAuthorizationHeader(): void
    {
        $request = $this->createRequest(new ConsumerService(new ConsumerSettings('the-key', 'the-secret')));

        self::assertSame(['Discogs key=the-key, secret=the-secret'], $request->getHeader('Authorization'));
        self::assertFalse($request->hasHeader('Discogs'));
    }

    public function testOAuthCredentialsGoInTheAuthorizationHeader(): void
    {
        $request = $this->createRequest(
            new OAuthService(new OAuthSettings('the-key', 'the-secret', 'the-token', 'the-token-secret')),
        );

        $value = $request->getHeaderLine('Authorization');
        self::assertStringStartsWith('OAuth oauth_consumer_key="the-key",oauth_nonce="', $value);
        self::assertStringContainsString(',oauth_token="the-token",', $value);
        self::assertStringContainsString(',oauth_signature="the-secret&the-token-secret",', $value);
        self::assertStringContainsString(',oauth_signature_method="PLAINTEXT",oauth_timestamp="', $value);
        self::assertFalse($request->hasHeader('OAuth'));
    }

    public function testPersonalTokenGoesInTheAuthorizationHeader(): void
    {
        $request = $this->createRequest(new PersonalService(new PersonalSettings('the-token')));

        self::assertSame(['Discogs token=the-token'], $request->getHeader('Authorization'));
        self::assertFalse($request->hasHeader('Discogs'));
    }

    public function testRequestHasTheClientHeaders(): void
    {
        $request = $this->createRequest(new PersonalService(new PersonalSettings('the-token')));

        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://api.discogs.com/releases/5308512', (string) $request->getUri());
        self::assertSame('application/vnd.discogs.v2.discogs+json', $request->getHeaderLine('Accept'));
        self::assertSame([''], $request->getHeader('Accept-Encoding'));
        self::assertSame('test-agent/1.0', $request->getHeaderLine('User-Agent'));
    }

    private function createRequest(AuthorizationServiceInterface $authorizationService): RequestInterface
    {
        return new AuthenticatedRequestFactory(
            $authorizationService,
            new RequestFactory(),
            new ClientSettings('https://api.discogs.com/', 'application/vnd.discogs.v2.discogs+json', 'test-agent/1.0'),
        )->createGetRequest('https://api.discogs.com/releases/5308512');
    }
}
