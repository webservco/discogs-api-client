<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Reader;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ResponseSampleFactory;
use Tests\Unit\Assets\TestResponseFactory;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;
use WebServCo\Discogs\Api\Client\Service\Reader\JsonResponseDecoder;

use function sprintf;

#[CoversClass(JsonResponseDecoder::class)]
final class JsonResponseDecoderTest extends TestCase
{
    /**
     * `assertEquals`: the keys are in the order of Discogs, not sorted.
     */
    public function testObjectOfAResponseWithStatus200(): void
    {
        self::assertEquals(
            [
                'blocked_from_sale' => false,
                'lowest_price' => ['currency' => 'EUR', 'value' => 2.38],
                'num_for_sale' => 30,
            ],
            new JsonResponseDecoder()->decode(
                new ResponseSampleFactory()->createResponse('marketplace-stats-eur-2144318'),
            ),
        );
    }

    #[DataProvider('provideBodiesThatAreNotAnObject')]
    public function testObjectDecodingRejectsNonObjects(string $body): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIs('The response is not a JSON object.');

        new JsonResponseDecoder()->decodeAsObject(new TestResponseFactory()->createResponseWithBody(200, $body));
    }

    public function testObjectDecodingRejectsInvalidJson(): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIs('The response is not JSON.');

        new JsonResponseDecoder()->decodeAsObject(new TestResponseFactory()->createResponseWithBody(200, '{'));
    }

    public function testEmptyObject(): void
    {
        self::assertSame(
            [],
            new JsonResponseDecoder()->decode(new TestResponseFactory()->createResponseWithBody(200, " {}\n")),
        );
    }

    /**
     * The status is the code, and the message has the `message` of the body when there is one.
     */
    #[DataProvider('provideErrorSamples')]
    public function testErrorStatusOfTheSamples(string $name, int $statusCode, string $message): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionCode($statusCode);
        $this->expectExceptionMessageIs($message);

        new JsonResponseDecoder()->decode(new ResponseSampleFactory()->createResponse($name));
    }

    /**
     * An error of a proxy can be HTML.
     */
    #[DataProvider('provideErrorBodiesWithoutAMessage')]
    public function testErrorStatusWithoutAMessage(int $statusCode, string $body): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionCode($statusCode);
        $this->expectExceptionMessageIs(sprintf('HTTP %d.', $statusCode));

        new JsonResponseDecoder()->decode(new TestResponseFactory()->createResponseWithBody($statusCode, $body));
    }

    public function testBodyThatIsNotJson(): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionCode(0);
        $this->expectExceptionMessageIs('The response is not JSON.');

        new JsonResponseDecoder()->decode(new TestResponseFactory()->createResponseWithBody(200, '{"num_for_sale":'));
    }

    #[DataProvider('provideBodiesThatAreNotAnObject')]
    public function testJsonThatIsNotAnObject(string $body): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionCode(0);
        $this->expectExceptionMessageIs('The response is not a JSON object.');

        new JsonResponseDecoder()->decode(new TestResponseFactory()->createResponseWithBody(200, $body));
    }

    /**
     * @return array<string,array{0:string}>
     */
    public static function provideBodiesThatAreNotAnObject(): array
    {
        return [
            'empty list' => ['[]'],
            'list' => ['[{"num_for_sale": 1}]'],
            'null' => ['null'],
            'number' => ['1'],
            'text' => ['"text"'],
        ];
    }

    /**
     * @return array<string,array{0:int,1:string}>
     */
    public static function provideErrorBodiesWithoutAMessage(): array
    {
        return [
            'empty' => [504, ''],
            'html' => [502, '<html><body>502 Bad Gateway</body></html>'],
            'json text' => [503, '"Service Unavailable"'],
            'message that is not text' => [500, '{"message": {"text": "error"}}'],
        ];
    }

    /**
     * @return array<string,array{0:string,1:int,2:string}>
     */
    public static function provideErrorSamples(): array
    {
        return [
            'marketplace statistics, not found' => [
                'marketplace-stats-eur-not-found-999999999',
                404,
                'HTTP 404. Release not found.',
            ],
            'release, not found' => [
                'not-found-999999999',
                404,
                'HTTP 404. That release does not exist or may have been deleted.',
            ],
            'too many requests, a newline as its body' => ['rate-limit-exceeded', 429, 'HTTP 429.'],
        ];
    }
}
