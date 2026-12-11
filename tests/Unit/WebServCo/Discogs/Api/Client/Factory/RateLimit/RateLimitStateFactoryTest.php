<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Factory\RateLimit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ResponseSampleFactory;
use Tests\Unit\Assets\TestResponseFactory;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

#[CoversClass(RateLimitState::class)]
#[CoversClass(RateLimitStateFactory::class)]
final class RateLimitStateFactoryTest extends TestCase
{
    /**
     * The header names of the samples are in lower case.
     */
    #[DataProvider('provideSamples')]
    public function testHeadersOfTheSamples(string $name, int $limit, int $remaining, int $used): void
    {
        $rateLimitState = new RateLimitStateFactory()
            ->createRateLimitState(new ResponseSampleFactory()->createResponse($name));

        self::assertEquals(new RateLimitState($limit, $remaining, $used), $rateLimitState);
    }

    public function testNoStateWithoutTheHeaders(): void
    {
        self::assertNull(
            new RateLimitStateFactory()->createRateLimitState(new TestResponseFactory()->createResponse(503)),
        );
    }

    #[DataProvider('provideInvalidLimits')]
    public function testNoStateWithAnInvalidLimit(string $limit): void
    {
        $response = new TestResponseFactory()->createResponse(200)
            ->withHeader('X-Discogs-Ratelimit', $limit)
            ->withHeader('X-Discogs-Ratelimit-Remaining', '10');

        self::assertNull(new RateLimitStateFactory()->createRateLimitState($response));
    }

    public function testMissingCountsAreNull(): void
    {
        $response = new TestResponseFactory()->createResponse(200)->withHeader('X-Discogs-Ratelimit', '25');

        self::assertEquals(
            new RateLimitState(25, null, null),
            new RateLimitStateFactory()->createRateLimitState($response),
        );
    }

    /**
     * @return array<string,array{0:string}>
     */
    public static function provideInvalidLimits(): array
    {
        return [
            'negative' => ['-1'],
            'not a number' => ['many'],
            'zero' => ['0'],
        ];
    }

    /**
     * @return array<string,array{0:string,1:int,2:int,3:int}>
     */
    public static function provideSamples(): array
    {
        return [
            'marketplace statistics, status 200' => ['marketplace-stats-eur-2144318', 60, 60, 0],
            'marketplace statistics, status 404' => ['marketplace-stats-eur-not-found-999999999', 60, 57, 3],
            'status 200' => ['rate-limit-1', 60, 45, 15],
            'status 404' => ['not-found-999999999', 60, 46, 14],
            'status 429' => ['rate-limit-exceeded', 60, 0, 60],
        ];
    }
}
