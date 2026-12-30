<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use DateTimeImmutable;
use WebServCo\Data\Contract\Transfer\DataTransferInterface;

final readonly class CollectionItem implements DataTransferInterface
{
    public function __construct(
        public int $releaseId,
        public int $instanceId,
        public int $folderId,
        public int $rating,
        public DateTimeImmutable $dateAdded,
        public ?string $thumb,
        /** @var list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionNote> */
        public array $notes,
    ) {
    }
}
