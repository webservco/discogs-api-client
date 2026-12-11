<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Client;

use Psr\Http\Client\ClientInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientStatistics;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

/**
 * A PSR-18 client that keeps to the Discogs rate limit, and tries a request again after a 429, a 500, 502, 503 or 504,
 * or a cURL time out.
 *
 * All the numbers of the rules are here.
 */
interface RateLimitedClientInterface extends ClientInterface
{
    /**
     * A request is tried this many times at most.
     */
    public const int MAX_ATTEMPTS = 10;

    /**
     * This many requests of the limit are left free: when the last response leaves `RESERVE` or fewer, the client waits
     * one slot before the next request. Discogs's count is the only one: the client keeps no count of its own.
     */
    public const int RESERVE = 1;

    /**
     * Statuses tried again at once: 500, 502, 503, 504.
     */
    public const array RETRIED_STATUS_CODES = [500, 502, 503, 504];

    /**
     * The code of a client exception tried again at once: a cURL time out (`CURLE_OPERATION_TIMEDOUT`).
     */
    public const int TIMEOUT_CODE = 28;

    /**
     * The wait before trying a request again after a 429.
     */
    public const float TOO_MANY_REQUESTS_DELAY_SECONDS = 3.0;

    /**
     * The wait after a 429 to the try of this number and later.
     */
    public const int TOO_MANY_REQUESTS_LONG_DELAY_FROM_TRY = 6;

    /**
     * The longer wait after a 429, from `TOO_MANY_REQUESTS_LONG_DELAY_FROM_TRY` on.
     */
    public const float TOO_MANY_REQUESTS_LONG_DELAY_SECONDS = 60.0;

    /**
     * Discogs's window: its count is a moving average over this many seconds, which drains gradually. It gives the
     * slot, `WINDOW_SECONDS / limit`: not the time after which a slot is free again.
     */
    public const float WINDOW_SECONDS = 60.0;

    /**
     * The counts since the client was created.
     */
    public function getStatistics(): ClientStatistics;

    /**
     * The rate limit headers of the last response that had them.
     */
    public function getRateLimitState(): RateLimitState;
}
