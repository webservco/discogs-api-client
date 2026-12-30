<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

final readonly class CollectionField implements DataTransferInterface
{
    public function __construct(
        public int $id,
        public string $name,
        public string $type,
        public int $position,
        public bool $public,
        /** @var list<string>|null */
        public ?array $options,
        public ?int $lines,
    ) {
    }
}
