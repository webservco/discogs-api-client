<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Reader;

use stdClass;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionPage;

/**
 * Read a response decoded with JsonResponseDecoderInterface::decodeAsObject().
 */
interface CollectionReaderInterface
{
    /**
     * @return list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionField>
     */
    public function readFields(stdClass $data): array;

    /**
     * @return list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionFolder>
     */
    public function readFolders(stdClass $data): array;

    public function readItems(stdClass $data): CollectionPage;
}
