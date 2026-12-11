<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use LogicException;
use OutOfBoundsException;
use Override;
use WebServCo\Configuration\Contract\ConfigurationGetterInterface;

use function array_key_exists;
use function get_debug_type;
use function sprintf;

/**
 * Configuration values from an array. Only the string values are read by the component.
 */
final readonly class ArrayConfigurationGetter implements ConfigurationGetterInterface
{
    /**
     * @param array<string,string> $values
     */
    public function __construct(private array $values)
    {
    }

    #[Override]
    public function get(string $key): string
    {
        if (!array_key_exists($key, $this->values)) {
            throw new OutOfBoundsException(sprintf('Configuration key "%s" does not exist.', $key));
        }

        return $this->values[$key];
    }

    /**
     * @return array<int,bool|float|int|string|null>
     */
    #[Override]
    public function getArray(string $key): array
    {
        throw new LogicException(sprintf('Not used by the component: getArray("%s").', $key));
    }

    /**
     * @SuppressWarnings("PHPMD.BooleanGetMethodName")
     */
    #[Override]
    public function getBool(string $key): bool
    {
        throw new LogicException(sprintf('Not used by the component: getBool("%s").', $key));
    }

    #[Override]
    public function getFloat(string $key): float
    {
        throw new LogicException(sprintf('Not used by the component: getFloat("%s").', $key));
    }

    #[Override]
    public function getInt(string $key): int
    {
        throw new LogicException(sprintf('Not used by the component: getInt("%s").', $key));
    }

    #[Override]
    public function getString(string $key): string
    {
        return $this->get($key);
    }

    #[Override]
    public function getValidatedScalarValue(mixed $value): bool|float|int|string|null
    {
        throw new LogicException(
            sprintf('Not used by the component: getValidatedScalarValue(%s).', get_debug_type($value)),
        );
    }

    /**
     * @return array<bool|float|int|string|null>|bool|float|int|string|null
     */
    #[Override]
    public function getValidatedValue(mixed $value): array|bool|float|int|string|null
    {
        throw new LogicException(
            sprintf('Not used by the component: getValidatedValue(%s).', get_debug_type($value)),
        );
    }
}
