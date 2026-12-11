<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use WebServCo\Http\Factory\Message\Request\RequestFactory;

use function abs;
use function array_shift;
use function file;
use function max;
use function str_getcsv;

use const FILE_IGNORE_NEW_LINES;

#[CoversNothing]
final class MinuteCountHttpClientTest extends TestCase
{
    #[DataProvider('provideDryRuns')]
    public function testModelApproximatesTheRecordedCounts(string $fileName, int $requests, int $maximumError): void
    {
        $lines = file(__DIR__ . '/Counts/' . $fileName, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            throw new RuntimeException('Could not read counts from ' . $fileName);
        }

        self::assertSame('seconds,status,limit,used,remaining', array_shift($lines));
        self::assertCount($requests, $lines);
        $timeService = new TestTimeService();
        $httpClient = new MinuteCountHttpClient($timeService, 0.0);
        $requestFactory = new RequestFactory();
        $request = $requestFactory->createRequest('GET', 'https://api.discogs.com/releases/1');
        $totalError = 0;
        $highestError = 0;
        foreach ($lines as $line) {
            $columns = str_getcsv($line, escape: '');
            $timeService->advance((float) $columns[0] - $timeService->now());
            $response = $httpClient->sendRequest($request);
            $actualUsed = (int) $response->getHeaderLine('x-discogs-ratelimit-used');
            $error = abs($actualUsed - (int) ($columns[3] ?? -1));
            $totalError += $error;
            $highestError = max($highestError, $error);
        }

        self::assertLessThan(0.5, $totalError / $requests);
        self::assertSame($maximumError, $highestError);
    }

    /** @return array<string,array{string,int,int}> */
    public static function provideDryRuns(): array
    {
        return [
            'dry run 1' => ['dry-run-1.csv', 130, 2],
            'dry run 2' => ['dry-run-2.csv', 135, 1],
        ];
    }
}
