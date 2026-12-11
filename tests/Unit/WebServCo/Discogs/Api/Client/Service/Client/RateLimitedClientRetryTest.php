<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\RateLimitedClientFixture;
use Tests\Unit\Assets\ResponseSampleFactory;
use Tests\Unit\Assets\TestClientException;
use Tests\Unit\Assets\TestResponseFactory;
use WebServCo\Discogs\Api\Client\Factory\RateLimit\RateLimitStateFactory;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;
use WebServCo\Discogs\Api\Client\Service\Client\RateLimitedClient;
use WebServCo\Discogs\Api\Client\Service\RateLimit\SlidingWindowRateLimiter;

/**
 * A 429 is tried again after 3 seconds, and from the sixth try after 60 seconds. A 500, 502, 503, 504 and a time out
 * are tried again at once. A request is tried 10 times at most.
 */
#[CoversClass(ClientStatistics::class)]
#[CoversClass(RateLimitedClient::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
#[UsesClass(SlidingWindowRateLimiter::class)]
final class RateLimitedClientRetryTest extends TestCase
{
    private const int TIMEOUT_CODE = 28;

    public function testTooManyRequestsWaitsThreeSeconds(): void
    {
        $response = new ResponseSampleFactory()->createResponse('rate-limit-1');
        $fixture = new RateLimitedClientFixture([new TestResponseFactory()->createResponse(429), $response]);

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame([3.0], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(2, 1, 1, 3.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    /**
     * Tries 2 to 5 after 3 seconds, tries 6 to 10 after 60 seconds. The tenth response is returned.
     */
    public function testTooManyRequestsWaitsLongerFromTheSixthTry(): void
    {
        $lastResponse = new TestResponseFactory()->createResponse(429);
        $fixture = new RateLimitedClientFixture([...$this->createResponses(429, 9), $lastResponse]);

        self::assertSame($lastResponse, $fixture->sendRequest());
        self::assertSame([3.0, 3.0, 3.0, 3.0, 60.0, 60.0, 60.0, 60.0, 60.0], $fixture->getTimeService()->getSleeps());
        self::assertSame(10, $fixture->getHttpClient()->getRequestCount());
        self::assertEquals(new ClientStatistics(10, 9, 10, 312.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    /**
     * The real 429 says that no request remains: after the 3 seconds, the headers make the client wait one slot.
     */
    public function testRealTooManyRequestsAlsoWaitsForTheHeaders(): void
    {
        $responseSampleFactory = new ResponseSampleFactory();
        $fixture = new RateLimitedClientFixture([
            $responseSampleFactory->createResponse('rate-limit-exceeded'),
            $responseSampleFactory->createResponse('rate-limit-1'),
        ]);

        self::assertSame(200, $fixture->sendRequest()->getStatusCode());
        self::assertSame([3.0, 1.0], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(2, 1, 1, 4.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    #[DataProvider('provideServerErrors')]
    public function testServerErrorIsTriedAgainAtOnce(int $statusCode): void
    {
        $response = new ResponseSampleFactory()->createResponse('rate-limit-1');
        $fixture = new RateLimitedClientFixture([new TestResponseFactory()->createResponse($statusCode), $response]);

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame([], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(2, 1, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    #[DataProvider('provideServerErrors')]
    public function testServerErrorTenTimesReturnsTheLastResponse(int $statusCode): void
    {
        $lastResponse = new TestResponseFactory()->createResponse($statusCode);
        $fixture = new RateLimitedClientFixture([...$this->createResponses($statusCode, 9), $lastResponse]);

        self::assertSame($lastResponse, $fixture->sendRequest());
        self::assertSame(10, $fixture->getHttpClient()->getRequestCount());
        self::assertEquals(new ClientStatistics(10, 9, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    public function testTimeoutIsTriedAgainAtOnce(): void
    {
        $response = new ResponseSampleFactory()->createResponse('rate-limit-1');
        $fixture = new RateLimitedClientFixture([
            new TestClientException('Operation timed out.', self::TIMEOUT_CODE),
            $response,
        ]);

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame([], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(2, 1, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    public function testTimeoutTenTimesThrowsTheLastException(): void
    {
        $exceptions = [];
        for ($index = 0; $index < 9; $index += 1) {
            $exceptions[] = new TestClientException('Operation timed out.', self::TIMEOUT_CODE);
        }
        $lastException = new TestClientException('Operation timed out.', self::TIMEOUT_CODE);
        $fixture = new RateLimitedClientFixture([...$exceptions, $lastException]);

        try {
            $fixture->sendRequest();
            self::fail('The request did not fail.');
        } catch (TestClientException $exception) {
            self::assertSame($lastException, $exception);
        }

        self::assertSame(10, $fixture->getHttpClient()->getRequestCount());
        self::assertEquals(new ClientStatistics(10, 9, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    /**
     * cURL error 7: could not connect.
     */
    public function testOtherClientExceptionIsThrownAtOnce(): void
    {
        $clientException = new TestClientException('Failed to connect.', 7);
        $fixture = new RateLimitedClientFixture([$clientException]);

        try {
            $fixture->sendRequest();
            self::fail('The request did not fail.');
        } catch (TestClientException $exception) {
            self::assertSame($clientException, $exception);
        }

        self::assertEquals(new ClientStatistics(1, 0, 0, 0.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    /**
     * @return array<string,array{0:int}>
     */
    public static function provideServerErrors(): array
    {
        return [
            'status 500' => [500],
            'status 502' => [502],
            'status 503' => [503],
            'status 504' => [504],
        ];
    }

    /**
     * Responses with the same status, each its own object.
     *
     * @return array<int,\Psr\Http\Message\ResponseInterface>
     */
    private function createResponses(int $statusCode, int $count): array
    {
        $testResponseFactory = new TestResponseFactory();
        $responses = [];
        for ($index = 0; $index < $count; $index += 1) {
            $responses[] = $testResponseFactory->createResponse($statusCode);
        }

        return $responses;
    }
}
