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
use WebServCo\Discogs\Api\Client\Service\Client\RetryAfterDelay;
use WebServCo\Discogs\Api\Client\Service\RateLimit\HeaderRateLimiter;

use function array_fill;

#[CoversClass(ClientStatistics::class)]
#[CoversClass(RateLimitedClient::class)]
#[CoversClass(RetryAfterDelay::class)]
#[UsesClass(HeaderRateLimiter::class)]
#[UsesClass(RateLimitState::class)]
#[UsesClass(RateLimitStateFactory::class)]
final class RateLimitedClientRetryTest extends TestCase
{
    private const int TIMEOUT_CODE = 28;

    public function testTooManyRequestsWithoutAQuotaWaitsAtLeastOneMinute(): void
    {
        $sampleFactory = new ResponseSampleFactory();
        $testResponseFactory = new TestResponseFactory();
        $response = $sampleFactory->createResponse('rate-limit-1');
        $fixture = new RateLimitedClientFixture(
            [$testResponseFactory->createResponse(429), $response],
            startTime: 56.0,
        );

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame([60.0], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(2, 1, 1, 60.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    #[DataProvider('provideRetryAfter')]
    public function testTooManyRequestsUsesRetryAfter(string $header, float $delay): void
    {
        $responseFactory = new TestResponseFactory();
        $response = $responseFactory->createResponse(200);
        $limited = $responseFactory->createResponse(429)->withHeader('Retry-After', $header);
        $fixture = new RateLimitedClientFixture([$limited, $response], secondsPerRequest: 0.5, startTime: 56.0);

        self::assertSame($response, $fixture->sendRequest());
        self::assertSame($delay > 0.0 ? [$delay] : [], $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(2, 1, 1, $delay), $fixture->getRateLimitedClient()->getStatistics());
    }

    public function testTooManyRequestsWaitsLongerFromTheSixthTry(): void
    {
        $testResponseFactory = new TestResponseFactory();
        $limited = $testResponseFactory->createResponse(429)->withHeader('Retry-After', '1');
        $fixture = new RateLimitedClientFixture(array_fill(0, 10, $limited));

        self::assertSame($limited, $fixture->sendRequest());
        self::assertSame([1.0, 1.0, 1.0, 1.0, 60.0, 60.0, 60.0, 60.0, 60.0], $fixture->getTimeService()->getSleeps());
        self::assertSame(10, $fixture->getHttpClient()->getRequestCount());
        self::assertEquals(new ClientStatistics(10, 9, 10, 304.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    public function testFinalTooManyRequestsDelaysTheNextRequest(): void
    {
        $testResponseFactory = new TestResponseFactory();
        $limited = $testResponseFactory->createResponse(429)->withHeader('Retry-After', '65');
        $response = $testResponseFactory->createResponse(200);
        $fixture = new RateLimitedClientFixture([...array_fill(0, 10, $limited), $response]);

        self::assertSame($limited, $fixture->sendRequest());
        self::assertCount(9, $fixture->getTimeService()->getSleeps());
        self::assertSame($response, $fixture->sendRequest());
        self::assertSame(array_fill(0, 10, 65.0), $fixture->getTimeService()->getSleeps());
        self::assertEquals(new ClientStatistics(11, 9, 10, 650.0), $fixture->getRateLimitedClient()->getStatistics());
    }

    public function testRealTooManyRequestsWaitsForTheNextMinuteAndCapacity(): void
    {
        $responseSampleFactory = new ResponseSampleFactory();
        $fixture = new RateLimitedClientFixture([
            $responseSampleFactory->createResponse('rate-limit-exceeded'),
            $responseSampleFactory->createResponse('rate-limit-1'),
        ], startTime: 56.0);

        self::assertSame(200, $fixture->sendRequest()->getStatusCode());
        $statistics = $fixture->getRateLimitedClient()->getStatistics();
        self::assertSame(1, $statistics->tooManyRequestsCount);
        self::assertSame(1, $statistics->retryCount);
        self::assertEqualsWithDelta(4.5 + 120.0 / 61.0, $statistics->secondsWaited, 0.000001);
    }

    public function testTooManyRequestsWithAnEstimateStillWaitsForTheNextMinute(): void
    {
        $responseSampleFactory = new ResponseSampleFactory();
        $available = $responseSampleFactory->createResponse('rate-limit-1');
        $limited = $responseSampleFactory->createResponse('rate-limit-exceeded');
        $fixture = new RateLimitedClientFixture([$available, $available, $limited, $available], startTime: 56.0);

        $fixture->sendRequest();
        $fixture->getTimeService()->advance(16.0);
        $fixture->sendRequest();

        self::assertSame($available, $fixture->sendRequest());
        self::assertCount(1, $fixture->getTimeService()->getSleeps());
        self::assertEqualsWithDelta(
            48.5 + 120.0 / 61.0,
            $fixture->getRateLimitedClient()->getStatistics()->secondsWaited,
            0.000001,
        );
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

    /** @return array<string,array{string,float}> */
    public static function provideRetryAfter(): array
    {
        return [
            'absolute date' => ['Thu, 01 Jan 1970 00:01:05 GMT', 8.5],
            'invalid value' => ['tomorrow', 60.0],
            'multiple values' => ['4, 8', 60.0],
            'obsolete asctime date' => ['Thu Jan  1 00:01:05 1970', 8.5],
            'obsolete RFC 850 date' => ['Thursday, 01-Jan-70 00:01:05 GMT', 8.5],
            'past date' => ['Thu, 01 Jan 1970 00:00:55 GMT', 0.0],
            'seconds' => ['004', 4.0],
            'unrepresentable integer' => ['999999999999999999999999999999', 60.0],
        ];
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
