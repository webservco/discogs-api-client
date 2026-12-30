<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Result;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

final readonly class CollectionNote implements DataTransferInterface
{
    public function __construct(public int $fieldId, public string $value)
    {
    }
}
