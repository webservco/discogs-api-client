<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Reader;

use OutOfBoundsException;
use stdClass;
use UnexpectedValueException;
use WebServCo\Data\Container\Extraction\DataExtractionContainer;
use WebServCo\Data\Contract\Extraction\DataExtractionContainerInterface;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;

use function array_is_list;
use function is_array;
use function sprintf;

/**
 * Reads values from decoded JSON. Array keys can be paths such as community/rating/count.
 * Missing or invalid values raise an ApiResponseException naming the key.
 */
final readonly class ValueReader
{
    // Decoded JSON holds values of any type.
    // @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint

    public function __construct(
        private DataExtractionContainerInterface $dataExtractionContainer = new DataExtractionContainer(true),
    ) {
    }

    /**
     * @param array<mixed>|\stdClass $data
     */
    public function readBoolean(array|stdClass $data, string $key): bool
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayDataExtractionService()
                ->getBoolean((array) $data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * @param array<mixed>|\stdClass $data
     */
    public function readInt(array|stdClass $data, string $key): int
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayDataExtractionService()->getInt((array) $data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * @param array<mixed>|\stdClass $data
     */
    public function readNonEmptyString(array|stdClass $data, string $key): string
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayNonEmptyDataExtractionService()
                ->getNonEmptyString((array) $data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * Null when the value is null or the key is missing.
     *
     * @param array<mixed> $data
     */
    public function readNullableInt(array $data, string $key): ?int
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayDataExtractionService()->getNullableInt($data, $key);
        } catch (UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * A JSON number: an int or a float. Discogs writes its prices and averages with a fraction (`8.0`), but a number
     * without one (`8`) would decode to an int.
     *
     * @param array<mixed> $data
     */
    public function readNumber(array $data, string $key): float
    {
        $reader = $this->dataExtractionContainer->getStrictArrayDataExtractionService();
        try {
            try {
                return $reader->getFloat($data, $key);
            } catch (UnexpectedValueException) {
                return (float) $reader->getInt($data, $key);
            }
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    // @phpcs:enable

    public function readObject(stdClass $data, string $key): stdClass
    {
        $value = $data->{$key} ?? null;
        if (!$value instanceof stdClass) {
            throw $this->createException($key);
        }

        return $value;
    }

    /**
     * @return list<\stdClass>
     */
    public function readObjectList(stdClass $data, string $key): array
    {
        $items = $data->{$key} ?? null;
        if (!is_array($items) || !array_is_list($items)) {
            throw $this->createException($key);
        }

        $objects = [];
        foreach ($items as $item) {
            if (!$item instanceof stdClass) {
                throw new ApiResponseException(sprintf('Invalid entry in "%s".', $key));
            }

            $objects[] = $item;
        }

        return $objects;
    }

    public function readString(stdClass $data, string $key): string
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayDataExtractionService()
                ->getString((array) $data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * @return list<string>
     */
    public function readStringList(stdClass $data, string $key): array
    {
        try {
            return $this->dataExtractionContainer->getStrictCollectionDataExtractionService()
                ->getStringList((array) $data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    private function createException(
        string $key,
        OutOfBoundsException|UnexpectedValueException|null $previous = null,
    ): ApiResponseException {
        return new ApiResponseException(sprintf('The response has no valid "%s".', $key), 0, $previous);
    }
}
