<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use Override;
use Psr\Log\AbstractLogger;
use Stringable;

use function array_map;
use function get_debug_type;
use function is_scalar;
use function is_string;

/**
 * Keeps what is logged.
 */
final class RecordingLogger extends AbstractLogger
{
    /**
     * Context values that are not scalar are kept as their type.
     *
     * @var array<int,array{context:array<array-key,bool|float|int|string|null>,level:string,message:string}>
     */
    private array $records = [];

    /**
     * @return array<int,array{context:array<array-key,bool|float|int|string|null>,level:string,message:string}>
     */
    public function getRecords(): array
    {
        return $this->records;
    }

    /**
     * @param array<mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'context' => array_map($this->createScalar(...), $context),
            'level' => is_string($level) ? $level : get_debug_type($level),
            'message' => (string) $message,
        ];
    }

    /**
     * Context values that are not scalar are kept as their type.
     */
    private function createScalar(mixed $value): bool|float|int|string|null
    {
        if (is_scalar($value) || $value === null) {
            return $value;
        }

        return get_debug_type($value);
    }
}
