<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Factory\Request\AbstractRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\UnauthenticatedRequestFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

#[CoversClass(AbstractRequestFactory::class)]
#[CoversClass(UnauthenticatedRequestFactory::class)]
#[UsesClass(ClientSettings::class)]
final class UnauthenticatedRequestFactoryTest extends TestCase
{
    public function testRequestHasTheClientHeadersAndNoCredentials(): void
    {
        $request = new UnauthenticatedRequestFactory(
            new RequestFactory(),
            new ClientSettings('https://api.discogs.com/', 'application/vnd.discogs.v2.discogs+json', 'test-agent/1.0'),
        )->createGetRequest('https://api.discogs.com/releases/5308512');

        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://api.discogs.com/releases/5308512', (string) $request->getUri());
        self::assertSame('application/vnd.discogs.v2.discogs+json', $request->getHeaderLine('Accept'));
        self::assertSame([''], $request->getHeader('Accept-Encoding'));
        self::assertSame('test-agent/1.0', $request->getHeaderLine('User-Agent'));
        self::assertFalse($request->hasHeader('Authorization'));
    }
}
