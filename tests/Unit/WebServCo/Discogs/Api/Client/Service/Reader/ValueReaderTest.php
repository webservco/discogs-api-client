<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Reader;

use OutOfBoundsException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;
use WebServCo\Discogs\Api\Client\Service\Reader\ValueReader;

use function sprintf;

#[CoversClass(ValueReader::class)]
final class ValueReaderTest extends TestCase
{
    private const array DATA = [
        'empty' => '',
        'false' => false,
        'list' => [1, 2],
        'null' => null,
        'object' => ['count' => 2, 'text' => 'EUR'],
        'one' => 1,
        'one-and-a-half' => 1.5,
        'text' => 'two',
    ];

    public function testValuesOfTheirType(): void
    {
        $valueReader = new ValueReader();

        self::assertFalse($valueReader->readBoolean(self::DATA, 'false'));
        self::assertSame(2, $valueReader->readInt(self::DATA, 'object/count'));
        self::assertSame('EUR', $valueReader->readNonEmptyString(self::DATA, 'object/text'));
        self::assertSame(1, $valueReader->readNullableInt(self::DATA, 'one'));
        self::assertSame(1.5, $valueReader->readNumber(self::DATA, 'one-and-a-half'));
    }

    public function testNumberWithoutAFraction(): void
    {
        self::assertSame(1.0, new ValueReader()->readNumber(self::DATA, 'one'));
    }

    public function testNullableIntIsNullWhenNullOrMissing(): void
    {
        $valueReader = new ValueReader();

        self::assertNull($valueReader->readNullableInt(self::DATA, 'null'));
        self::assertNull($valueReader->readNullableInt(self::DATA, 'missing'));
        self::assertNull($valueReader->readNullableInt(self::DATA, 'object/missing'));
    }

    public function testMissingValueNamesTheKey(): void
    {
        try {
            new ValueReader()->readInt(self::DATA, 'object/missing');
        } catch (ApiResponseException $exception) {
            self::assertSame('The response has no valid "object/missing".', $exception->getMessage());
            self::assertSame(0, $exception->getCode());
            self::assertInstanceOf(OutOfBoundsException::class, $exception->getPrevious());

            return;
        }

        self::fail('No ApiResponseException.');
    }

    public function testValueOfAnotherTypeNamesTheKey(): void
    {
        try {
            new ValueReader()->readBoolean(self::DATA, 'one');
        } catch (ApiResponseException $exception) {
            self::assertSame('The response has no valid "one".', $exception->getMessage());
            self::assertInstanceOf(UnexpectedValueException::class, $exception->getPrevious());

            return;
        }

        self::fail('No ApiResponseException.');
    }

    public function testEmptyTextIsNotANonEmptyString(): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIs('The response has no valid "empty".');

        new ValueReader()->readNonEmptyString(self::DATA, 'empty');
    }

    public function testListIsNotAnInt(): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIs('The response has no valid "list".');

        new ValueReader()->readInt(self::DATA, 'list');
    }

    public function testTextIsNotANullableInt(): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIs('The response has no valid "text".');

        new ValueReader()->readNullableInt(self::DATA, 'text');
    }

    #[DataProvider('provideValuesThatAreNotANumber')]
    public function testValueThatIsNotANumber(string $key): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIs(sprintf('The response has no valid "%s".', $key));

        new ValueReader()->readNumber(self::DATA, $key);
    }

    /**
     * @return array<string,array{0:string}>
     */
    public static function provideValuesThatAreNotANumber(): array
    {
        return [
            'boolean' => ['false'],
            'missing' => ['missing'],
            'null' => ['null'],
            'text' => ['text'],
        ];
    }
}
