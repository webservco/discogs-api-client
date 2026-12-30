<?php

declare(strict_types=1);

namespace Tests\Unit\WebServCo\Discogs\Api\Client\Service\Reader;

use DateTimeInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tests\Unit\Assets\TestResponseFactory;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionField;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionFolder;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionItem;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionNote;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\CollectionPage;
use WebServCo\Discogs\Api\Client\Service\Reader\CollectionReader;
use WebServCo\Discogs\Api\Client\Service\Reader\JsonResponseDecoder;
use WebServCo\Discogs\Api\Client\Service\Reader\ValueReader;

/**
 * Hand-written examples. Private collection responses stay outside the repository.
 */
#[CoversClass(CollectionField::class)]
#[CoversClass(CollectionFolder::class)]
#[CoversClass(CollectionItem::class)]
#[CoversClass(CollectionNote::class)]
#[CoversClass(CollectionPage::class)]
#[CoversClass(CollectionReader::class)]
#[CoversClass(JsonResponseDecoder::class)]
#[CoversClass(ValueReader::class)]
final class CollectionReaderTest extends TestCase
{
    private const string COPY = '{"id":7,"instance_id":3000000001,"folder_id":1,"rating":0';
    private const string DATE = ',"date_added":"2024-02-29T23:59:58-07:00"';
    private const string PAGE = '{"pagination":{"page":2,"pages":2,"per_page":100,"items":101},"releases":';

    public function testFieldSettingsAndOrder(): void
    {
        $data = $this->decode('{"fields":[
            {"id":5,"name":"A","type":"dropdown","public":true,"position":1,"options":["B","A","0"]},
            {"id":2,"name":"B","type":"textarea","public":false,"position":2,"lines":3}
        ]}');

        self::assertEquals(
            [
                new CollectionField(5, 'A', 'dropdown', 1, true, ['B', 'A', '0'], null),
                new CollectionField(2, 'B', 'textarea', 2, false, null, 3),
            ],
            new CollectionReader()->readFields($data),
        );
    }

    public function testDropdownRequiresStringOptions(): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIsOrContains('options');

        new CollectionReader()->readFields($this->decode('{"fields":[
            {"id":5,"name":"A","type":"dropdown","public":true,"position":1,"options":["B",0]}
        ]}'));
    }

    public function testAllFolderAndEmptyFolder(): void
    {
        self::assertEquals(
            [new CollectionFolder(0, 'All', 0), new CollectionFolder(1, 'Default', 0)],
            new CollectionReader()->readFolders($this->decode('{"folders":[
                {"id":0,"name":"All","count":0},{"id":1,"name":"Default","count":0}
            ]}')),
        );
    }

    public function testCopyWithNotes(): void
    {
        $data = $this->decode(self::PAGE . '[' . self::COPY . self::DATE . ',
            "basic_information":{"thumb":""},
            "notes":[{"field_id":2,"value":"  a\n "},{"field_id":5,"value":"0"},{"field_id":4,"value":""}]
        }]}');
        $page = new CollectionReader()->readItems($data);

        self::assertSame([2, 2, 100, 101], [$page->page, $page->pages, $page->perPage, $page->items]);
        $copy = $this->onlyCopy($page);
        self::assertSame(7, $copy->releaseId);
        self::assertSame(3_000_000_001, $copy->instanceId);
        self::assertSame(1, $copy->folderId);
        self::assertSame(0, $copy->rating);
        self::assertSame('2024-02-29T23:59:58-07:00', $copy->dateAdded->format(DateTimeInterface::ATOM));
        self::assertSame('', $copy->thumb);
        self::assertEquals(
            [new CollectionNote(2, "  a\n "), new CollectionNote(5, '0'), new CollectionNote(4, '')],
            $copy->notes,
        );
    }

    public function testAbsentAndEmptyNotes(): void
    {
        foreach (['', ',"notes":[]'] as $notes) {
            $data = $this->decode(self::PAGE . '[' . self::COPY . self::DATE . $notes . '}]}');
            $page = new CollectionReader()->readItems($data);
            $copy = $this->onlyCopy($page);
            self::assertSame([], $copy->notes);
            self::assertNull($copy->thumb);
        }
    }

    public function testEmptyPage(): void
    {
        $data = $this->decode('{"pagination":{"page":1,"pages":0,"per_page":100,"items":0},"releases":[]}');

        self::assertEquals(new CollectionPage(1, 0, 0, 100, []), new CollectionReader()->readItems($data));
    }

    #[DataProvider('provideInvalidPages')]
    public function testInvalidPage(string $body, string $key): void
    {
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessageIsOrContains($key);

        new CollectionReader()->readItems($this->decode($body));
    }

    /**
     * @return array<string,array{0:string,1:string}>
     */
    public static function provideInvalidPages(): array
    {
        $copy = self::PAGE . '[' . self::COPY;
        $dated = $copy . self::DATE;

        return [
            'invalid copy' => [self::PAGE . '[null]}', 'releases'],
            'invalid date' => [$copy . ',"date_added":"2023-02-29T23:59:58+00:00"}]}', 'date_added'],
            'invalid note' => [$dated . ',"notes":[{"field_id":2,"value":0}]}]}', 'value'],
            'invalid offset' => [$copy . ',"date_added":"2024-02-29T23:59:58+24:00"}]}', 'date_added'],
            'invalid rating' => [self::PAGE . '[{"rating":6}]}', 'rating'],
            'invalid thumbnail' => [$dated . ',"basic_information":{"thumb":1}}]}', 'thumb'],
            'missing date' => [$copy . '}]}', 'date_added'],
            'missing list' => ['{"pagination":{"page":1,"pages":0,"per_page":100,"items":0}}', 'releases'],
            'no offset' => [$copy . ',"date_added":"2024-02-29T23:59:58"}]}', 'date_added'],
            'no pagination' => ['{"releases":[]}', 'pagination'],
            'null notes' => [$dated . ',"notes":null}]}', 'notes'],
            'object for list' => [self::PAGE . '{}}', 'releases'],
            'text page' => ['{"pagination":{"page":"1"},"releases":[]}', 'page'],
        ];
    }

    private function onlyCopy(CollectionPage $page): CollectionItem
    {
        $copy = $page->releases[0] ?? self::fail('Expected a collection copy.');
        self::assertCount(1, $page->releases);

        return $copy;
    }

    private function decode(string $body): stdClass
    {
        return new JsonResponseDecoder()->decodeAsObject(new TestResponseFactory()->createResponseWithBody(200, $body));
    }
}
