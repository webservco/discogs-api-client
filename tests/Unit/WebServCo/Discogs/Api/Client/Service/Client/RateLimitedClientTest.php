<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use Tests\Unit\Assets\RateLimitedClientFixture;
use Tests\Unit\Assets\ResponseSampleFactory;
use Tests\Unit\Assets\TestResponseFactory;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;

use function array_column;

#[CoversClass(ClientStatistics::class)]
#[CoversClass(RateLimitedClient::class)]
#[UsesClass(HeaderRateLimiter::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
final class RateLimitedClientTest extends TestCase
{
    /**
     * Any status but 429, 500, 502, 503 and 504 is returned as it is, after one try.
     */
    #[DataProvider('provideResponses')]
    public function testResponseIsReturnedAtOnce(string $sample, int $statusCode): void
    {
        $testResponseFactory = new TestResponseFactory();
        $responseSampleFactory = new ResponseSampleFactory();
        $response = $sample === ''
            ? $testResponseFactory->createResponse($statusCode)
            : $responseSampleFactory->createResponse($sample);
        $fixture = new RateLimitedClientFixture([$response]);

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame(1, $fixture->getHttpClient()->getRequestCount());
        self::assertEquals(new ClientStatistics(1, 0, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    /**
     * The state of the last response that had the headers.
     */
    public function testRateLimitStateOfTheLastResponseWithTheHeaders(): void
    {
        $testResponseFactory = new TestResponseFactory();
        $responseSampleFactory = new ResponseSampleFactory();
        $fixture = new RateLimitedClientFixture([
            $responseSampleFactory->createResponse('rate-limit-1'),
            $testResponseFactory->createResponse(200),
        ]);

        self::assertEquals(new RateLimitState(null, null, null), $fixture->getRateLimitedClient()->getRateLimitState());
        $fixture->sendRequest();
        self::assertEquals(new RateLimitState(60, 45, 15), $fixture->getRateLimitedClient()->getRateLimitState());
        $fixture->sendRequest();

        self::assertEquals(new RateLimitState(60, 45, 15), $fixture->getRateLimitedClient()->getRateLimitState());
    }

    public function testRetryAndSleepAreLogged(): void
    {
        $responseFactory = new TestResponseFactory();
        $fixture = new RateLimitedClientFixture([
            $responseFactory->createResponse(429, 60, 60),
            $responseFactory->createResponse(503),
            $responseFactory->createResponse(200),
        ]);
        $fixture->sendRequest();

        $records = $fixture->getLogger()->getRecords();

        self::assertSame([LogLevel::DEBUG, LogLevel::DEBUG, LogLevel::DEBUG], array_column($records, 'level'));
        self::assertSame([
            'Trying the request again after status 429 (try 2 of 10).',
            'Waiting 1.000 seconds: the last response leaves -1 of 60 requests, estimated 60.00 '
                . 'from the previous minute, waiting for a slot in the same minute.',
            'Trying the request again after status 503 (try 3 of 10).',
        ], array_column($records, 'message'));
    }

    /**
     * @return array<string,array{0:string,1:int}>
     */
    public static function provideResponses(): array
    {
        return [
            'status 200, a sample' => ['rate-limit-1', 200],
            'status 401' => ['', 401],
            'status 403' => ['', 403],
            'status 404, a sample' => ['not-found-999999999', 404],
        ];
    }
}
