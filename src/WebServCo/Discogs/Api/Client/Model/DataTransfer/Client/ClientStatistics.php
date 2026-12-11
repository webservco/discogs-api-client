<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\DataTransfer\Client;

use WebServCo\Data\Contract\Transfer\DataTransferInterface;

final readonly class ClientStatistics implements DataTransferInterface
{
    public function __construct(
        // Every try, the first ones and the ones after a failure.
        public int $requestCount,
        // The tries after a failure: a 429, a 500, 502, 503 or 504, a time out.
        public int $retryCount,
        // The responses with the status 429.
        public int $tooManyRequestsCount,
        // The seconds slept: by the rate limit, and after a 429.
        public float $secondsWaited,
    ) {
    }
}
