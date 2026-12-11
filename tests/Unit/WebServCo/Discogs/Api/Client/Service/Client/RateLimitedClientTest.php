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
        $response = $sample === ''
            ? new TestResponseFactory()->createResponse($statusCode)
            : new ResponseSampleFactory()->createResponse($sample);
        $fixture = new RateLimitedClientFixture([$response]);

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame($statusCode, $response->getStatusCode());
        self::assertSame(1, $fixture->getHttpClient()->getRequestCount());
        self::assertEquals(new ClientStatistics(1, 0, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    /**
     * Through the client, at a limit of 60: 120 requests in 60 seconds go at once, however many went before, as their
     * responses leave more than one. The next two responses leave 1 and 0 (the values are from before the request): the
     * request after each waits one slot. The last response has a count that drained.
     */
    public function testPacingByTheCount(): void
    {
        $testResponseFactory = new TestResponseFactory();
        $responses = [];
        for ($index = 0; $index < 120; $index += 1) {
            // `used` 0 to 57, and again: Discogs's count drains as the minute goes on.
            $responses[] = $testResponseFactory->createResponse(200, 60, $index % 58);
        }
        $responses[] = $testResponseFactory->createResponse(200, 60, 58);
        $responses[] = $testResponseFactory->createResponse(200, 60, 59);
        $responses[] = $testResponseFactory->createResponse(200, 60, 30);
        $fixture = new RateLimitedClientFixture($responses, 0.5);

        for ($index = 0; $index < 123; $index += 1) {
            $fixture->sendRequest();
        }

        self::assertSame([1.0, 1.0], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(123, 0, 0, 2.0), $fixture->getRateLimitedClient()->getStatistics());
        self::assertEquals(new RateLimitState(60, 30, 30), $fixture->getRateLimitedClient()->getRateLimitState());
    }

    /**
     * The state of the last response that had the headers.
     */
    public function testRateLimitStateOfTheLastResponseWithTheHeaders(): void
    {
        $fixture = new RateLimitedClientFixture([
            new ResponseSampleFactory()->createResponse('rate-limit-1'),
            new TestResponseFactory()->createResponse(200),
        ]);

        self::assertEquals(new RateLimitState(null, null, null), $fixture->getRateLimitedClient()->getRateLimitState());
        $fixture->sendRequest();
        self::assertEquals(new RateLimitState(60, 45, 15), $fixture->getRateLimitedClient()->getRateLimitState());
        $fixture->sendRequest();

        self::assertEquals(new RateLimitState(60, 45, 15), $fixture->getRateLimitedClient()->getRateLimitState());
    }

    public function testRetryAndSleepAreLogged(): void
    {
        $fixture = new RateLimitedClientFixture($this->createResponses(429, 503, 200));
        $fixture->sendRequest();

        self::assertSame(
            [
                [
                    'context' => ['attempt' => 2, 'reason' => 'status 429'],
                    'level' => LogLevel::DEBUG,
                    'message' => 'Trying the request again after status 429 (try 2 of 10).',
                ],
                [
                    'context' => ['reason' => 'status 429', 'seconds' => 3.0],
                    'level' => LogLevel::DEBUG,
                    'message' => 'Waiting 3.000 seconds: status 429.',
                ],
                [
                    'context' => ['attempt' => 3, 'reason' => 'status 503'],
                    'level' => LogLevel::DEBUG,
                    'message' => 'Trying the request again after status 503 (try 3 of 10).',
                ],
            ],
            $fixture->getLogger()->getRecords(),
        );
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

    /**
     * @return array<int,\Psr\Http\Message\ResponseInterface>
     */
    private function createResponses(int ...$statusCodes): array
    {
        $testResponseFactory = new TestResponseFactory();
        $responses = [];
        foreach ($statusCodes as $statusCode) {
            $responses[] = $testResponseFactory->createResponse($statusCode);
        }

        return $responses;
    }
}
