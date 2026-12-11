<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Reader;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ResponseSampleFactory;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\ReleaseCommunity;
use WebServCo\Discogs\Api\Client\Service\Reader\JsonResponseDecoder;
use WebServCo\Discogs\Api\Client\Service\Reader\ReleaseCommunityReader;
use WebServCo\Discogs\Api\Client\Service\Reader\ValueReader;

#[CoversClass(ReleaseCommunity::class)]
#[CoversClass(ReleaseCommunityReader::class)]
#[UsesClass(JsonResponseDecoder::class)]
#[UsesClass(ValueReader::class)]
final class ReleaseCommunityReaderTest extends TestCase
{
    #[DataProvider('provideSamples')]
    public function testSamples(string $name, ReleaseCommunity $expected): void
    {
        self::assertEquals(
            $expected,
            new ReleaseCommunityReader()->read(
                new JsonResponseDecoder()->decode(new ResponseSampleFactory()->createResponse($name)),
            ),
        );
    }

    public function testAverageWithoutAFraction(): void
    {
        self::assertEquals(
            new ReleaseCommunity(3, 1, 1, 5.0),
            new ReleaseCommunityReader()->read(
                ['community' => ['have' => 3, 'rating' => ['average' => 5, 'count' => 1], 'want' => 1]],
            ),
        );
    }

    /**
     * @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
     * @param array<mixed> $release
     * @phpcs:enable
     */
    #[DataProvider('provideWrongShapes')]
    public function testWrongShapeNamesTheKey(array $release, string $message): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionCode(0);
        $this->expectExceptionMessageIs($message);

        new ReleaseCommunityReader()->read($release);
    }

    /**
     * @return array<string,array{0:string,1:\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\ReleaseCommunity}>
     */
    public static function provideSamples(): array
    {
        return [
            'a draft, no rating' => ['draft-36098194', new ReleaseCommunity(1, 0, 0, 0.0)],
            'many ratings' => ['release-2144318', new ReleaseCommunity(789, 303, 84, 4.21)],
            'two ratings' => ['rate-limit-1', new ReleaseCommunity(24, 11, 2, 3.5)],
        ];
    }

    /**
     * @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
     * @return array<string,array{0:array<mixed>,1:string}>
     * @phpcs:enable
     */
    public static function provideWrongShapes(): array
    {
        return [
            'average as text' => [
                ['community' => ['have' => 3, 'rating' => ['average' => '4.2', 'count' => 1], 'want' => 1]],
                'The response has no valid "community/rating/average".',
            ],
            'no community' => [['id' => 2144318], 'The response has no valid "community/have".'],
            'no rating' => [
                ['community' => ['have' => 3, 'want' => 1]],
                'The response has no valid "community/rating/count".',
            ],
            'want null' => [
                ['community' => ['have' => 3, 'rating' => ['average' => 4.2, 'count' => 1], 'want' => null]],
                'The response has no valid "community/want".',
            ],
        ];
    }
}
