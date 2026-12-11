<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Reader;

use OutOfBoundsException;
use UnexpectedValueException;
use WebServCo\Data\Container\Extraction\DataExtractionContainer;
use WebServCo\Data\Contract\Extraction\DataExtractionContainerInterface;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;

use function sprintf;

/**
 * Reads one value of a decoded response, with the strict services of `webservco/data`. A key can be a path
 * (`community/rating/count`). A value that is missing, or of another type, is an `ApiResponseException` that names the
 * key.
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
     * @param array<mixed> $data
     */
    public function readBoolean(array $data, string $key): bool
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayDataExtractionService()->getBoolean($data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * @param array<mixed> $data
     */
    public function readInt(array $data, string $key): int
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayDataExtractionService()->getInt($data, $key);
        } catch (OutOfBoundsException | UnexpectedValueException $exception) {
            throw $this->createException($key, $exception);
        }
    }

    /**
     * @param array<mixed> $data
     */
    public function readNonEmptyString(array $data, string $key): string
    {
        try {
            return $this->dataExtractionContainer->getStrictArrayNonEmptyDataExtractionService()
                ->getNonEmptyString($data, $key);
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

    private function createException(
        string $key,
        OutOfBoundsException|UnexpectedValueException $previous,
    ): ApiResponseException {
        return new ApiResponseException(sprintf('The response has no valid "%s".', $key), 0, $previous);
    }

    // @phpcs:enable
}
