<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Reader;

use DateTimeImmutable;
use DateTimeInterface;
use Override;
use stdClass;
use WebServCo\Discogs\Api\Client\Contract\Service\Reader\CollectionReaderInterface;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionField;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionFolder;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionItem;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionNote;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionPage;

use function date_create_immutable_from_format;
use function preg_match;
use function property_exists;

final readonly class CollectionReader implements CollectionReaderInterface
{
    public function __construct(private ValueReader $valueReader = new ValueReader())
    {
    }

    /**
     * @return list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionField>
     */
    #[Override]
    public function readFields(stdClass $data): array
    {
        $fields = [];
        foreach ($this->valueReader->readObjectList($data, 'fields') as $field) {
            $type = $this->valueReader->readNonEmptyString($field, 'type');
            $fields[] = new CollectionField(
                $this->valueReader->readInt($field, 'id'),
                $this->valueReader->readString($field, 'name'),
                $type,
                $this->valueReader->readInt($field, 'position'),
                $this->valueReader->readBoolean($field, 'public'),
                $type === 'dropdown' ? $this->valueReader->readStringList($field, 'options') : null,
                $type === 'textarea' ? $this->valueReader->readInt($field, 'lines') : null,
            );
        }

        return $fields;
    }

    /**
     * @return list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionFolder>
     */
    #[Override]
    public function readFolders(stdClass $data): array
    {
        $folders = [];
        foreach ($this->valueReader->readObjectList($data, 'folders') as $folder) {
            $folders[] = new CollectionFolder(
                $this->valueReader->readInt($folder, 'id'),
                $this->valueReader->readString($folder, 'name'),
                $this->valueReader->readInt($folder, 'count'),
            );
        }

        return $folders;
    }

    #[Override]
    public function readItems(stdClass $data): CollectionPage
    {
        $pagination = $this->valueReader->readObject($data, 'pagination');
        $releases = [];
        foreach ($this->valueReader->readObjectList($data, 'releases') as $release) {
            $releases[] = $this->readItem($release);
        }

        return new CollectionPage(
            $this->valueReader->readInt($pagination, 'page'),
            $this->valueReader->readInt($pagination, 'pages'),
            $this->valueReader->readInt($pagination, 'items'),
            $this->valueReader->readInt($pagination, 'per_page'),
            $releases,
        );
    }

    private function readItem(stdClass $release): CollectionItem
    {
        $rating = $this->valueReader->readInt($release, 'rating');
        if ($rating < 0 || $rating > 5) {
            throw new ApiResponseException('The response has no valid "rating".');
        }

        return new CollectionItem(
            $this->valueReader->readInt($release, 'id'),
            $this->valueReader->readInt($release, 'instance_id'),
            $this->valueReader->readInt($release, 'folder_id'),
            $rating,
            $this->readDateAdded($this->valueReader->readString($release, 'date_added')),
            $this->readThumbnail($release),
            $this->readNotes($release),
        );
    }

    private function readDateAdded(string $value): DateTimeImmutable
    {
        // PHP accepts out-of-range dates and offsets and normalises them.
        if (preg_match('/\A\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-](?:[01]\d|2[0-3]):[0-5]\d\z/', $value) === 1) {
            $date = date_create_immutable_from_format(DateTimeInterface::ATOM, $value);
            if ($date !== false && $date->format(DateTimeInterface::ATOM) === $value) {
                return $date;
            }
        }

        throw new ApiResponseException('The response has no valid "date_added".');
    }

    private function readThumbnail(stdClass $release): ?string
    {
        if (!isset($release->basic_information)) {
            return null;
        }
        $information = $this->valueReader->readObject($release, 'basic_information');

        return isset($information->thumb)
            ? $this->valueReader->readString($information, 'thumb')
            : null;
    }

    /**
     * @return list<\WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionNote>
     */
    private function readNotes(stdClass $release): array
    {
        if (!property_exists($release, 'notes')) {
            return [];
        }

        $notes = [];
        foreach ($this->valueReader->readObjectList($release, 'notes') as $note) {
            $notes[] = new CollectionNote(
                $this->valueReader->readInt($note, 'field_id'),
                $this->valueReader->readString($note, 'value'),
            );
        }

        return $notes;
    }
}
