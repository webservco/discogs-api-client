<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Model\Enum;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;

use function array_column;

#[CoversClass(Currency::class)]
final class CurrencyTest extends TestCase
{
    public function testTheCurrenciesOfTheDocumentation(): void
    {
        self::assertSame(
            ['AUD', 'BRL', 'CAD', 'CHF', 'EUR', 'GBP', 'JPY', 'MXN', 'NZD', 'SEK', 'USD', 'ZAR'],
            array_column(Currency::cases(), 'value'),
        );
    }
}
