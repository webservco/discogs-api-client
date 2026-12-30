<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

final readonly class CollectionPage implements DataTransferInterface
{
    public function __construct(
        public int $page,
        public int $pages,
        public int $items,
        public int $perPage,
        /** @var list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionItem> */
        public array $releases,
    ) {
    }
}
