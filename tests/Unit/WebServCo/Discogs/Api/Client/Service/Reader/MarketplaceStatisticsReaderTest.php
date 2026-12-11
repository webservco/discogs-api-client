<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Reader;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assets\ResponseSampleFactory;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\MarketplaceStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\Price;
use WebServCo\Discogs\Api\Client\Service\Reader\JsonResponseDecoder;
use WebServCo\Discogs\Api\Client\Service\Reader\MarketplaceStatisticsReader;
use WebServCo\Discogs\Api\Client\Service\Reader\ValueReader;

#[CoversClass(MarketplaceStatistics::class)]
#[CoversClass(MarketplaceStatisticsReader::class)]
#[CoversClass(Price::class)]
#[UsesClass(JsonResponseDecoder::class)]
#[UsesClass(ValueReader::class)]
final class MarketplaceStatisticsReaderTest extends TestCase
{
    #[DataProvider('provideSamples')]
    public function testSamples(string $name, MarketplaceStatistics $expected): void
    {
        self::assertEquals(
            $expected,
            new MarketplaceStatisticsReader()->read(
                new JsonResponseDecoder()->decode(new ResponseSampleFactory()->createResponse($name)),
            ),
        );
    }

    /**
     * As the documentation has it, for a release with nothing for sale and for one blocked from sale. No real
     * response has it.
     */
    public function testNullValuesOfTheDocumentation(): void
    {
        self::assertEquals(
            new MarketplaceStatistics(null, null, true),
            new MarketplaceStatisticsReader()->read(
                ['blocked_from_sale' => true, 'lowest_price' => null, 'num_for_sale' => null],
            ),
        );
    }

    public function testMissingNumberForSaleAndPriceAreNull(): void
    {
        self::assertEquals(
            new MarketplaceStatistics(null, null, false),
            new MarketplaceStatisticsReader()->read(['blocked_from_sale' => false]),
        );
    }

    public function testPriceWithoutAFraction(): void
    {
        self::assertEquals(
            new MarketplaceStatistics(1, new Price(3.0, 'EUR'), false),
            new MarketplaceStatisticsReader()->read([
                'blocked_from_sale' => false,
                'lowest_price' => ['currency' => 'EUR', 'value' => 3],
                'num_for_sale' => 1,
            ]),
        );
    }

    /**
     * @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
     * @param array<mixed> $statistics
     * @phpcs:enable
     */
    #[DataProvider('provideWrongShapes')]
    public function testWrongShapeNamesTheKey(array $statistics, string $message): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionCode(0);
        $this->expectExceptionMessageIs($message);

        new MarketplaceStatisticsReader()->read($statistics);
    }

    /**
     * @return array<string,array{0:string,1:\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\MarketplaceStatistics}>
     */
    public static function provideSamples(): array
    {
        return [
            'copies for sale' => [
                'marketplace-stats-eur-2144318',
                new MarketplaceStatistics(30, new Price(2.38, 'EUR'), false),
            ],
            'copies for sale, no currency asked for: the currency of the account' => [
                'marketplace-stats-2144318',
                new MarketplaceStatistics(30, new Price(2.38, 'EUR'), false),
            ],
            'draft' => ['marketplace-stats-eur-draft-36098194', new MarketplaceStatistics(0, null, false)],
            'nothing for sale' => ['marketplace-stats-eur-5709266', new MarketplaceStatistics(0, null, false)],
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
            'blocked from sale missing' => [
                ['lowest_price' => null, 'num_for_sale' => 0],
                'The response has no valid "blocked_from_sale".',
            ],
            'number for sale as text' => [
                ['blocked_from_sale' => false, 'lowest_price' => null, 'num_for_sale' => '1'],
                'The response has no valid "num_for_sale".',
            ],
            'price as a bare number, as in a release' => [
                ['blocked_from_sale' => false, 'lowest_price' => 2.38, 'num_for_sale' => 1],
                'The response has no valid "lowest_price/value".',
            ],
            'price without a currency' => [
                ['blocked_from_sale' => false, 'lowest_price' => ['value' => 2.38], 'num_for_sale' => 1],
                'The response has no valid "lowest_price/currency".',
            ],
        ];
    }
}
