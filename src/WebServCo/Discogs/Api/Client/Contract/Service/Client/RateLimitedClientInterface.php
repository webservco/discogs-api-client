<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Client;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface;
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
     * A count within this many seconds of the end of a minute is too late to estimate the previous minute.
     */
    public const float MINUTE_ESTIMATE_CUTOFF_SECONDS = 5.0;

    /**
     * Allow for the difference between the local clock and Discogs's clock when waiting for a minute to end.
     */
    public const float MINUTE_MARGIN_SECONDS = 0.5;

    /**
     * This many requests of the limit are left free: when the last response leaves `RESERVE` or fewer, the client waits
     * for Discogs's count to free a request.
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
     * The wait after a 429 to the try of this number and later.
     */
    public const int TOO_MANY_REQUESTS_LONG_DELAY_FROM_TRY = 6;

    /**
     * The minimum delay after a 429, from `TOO_MANY_REQUESTS_LONG_DELAY_FROM_TRY` on.
     */
    public const float TOO_MANY_REQUESTS_LONG_DELAY_SECONDS = 60.0;

    /**
     * The length of a clock minute. The previous minute's requests drain evenly over the current minute.
     */
    public const float WINDOW_SECONDS = 60.0;

    /**
     * Build the GET after pacing on every attempt. Use this for OAuth so each send gets a fresh header.
     * PSR-18 sendRequest() takes an already prepared request.
     */
    public function sendGetRequest(RequestFactoryInterface $requestFactory, string $url): ResponseInterface;

    /**
     * The counts since the client was created.
     */
    public function getStatistics(): ClientStatistics;

    /**
     * The rate limit headers of the last response that had them.
     */
    public function getRateLimitState(): RateLimitState;
}
