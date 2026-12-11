<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\RateLimit;

use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\RateLimit\RateLimitState;

use function filter_var;
use function is_int;

use const FILTER_VALIDATE_INT;

final class RateLimitStateFactory
{
    /**
     * Null when the response has no `X-Discogs-Ratelimit` header with a whole number above 0.
     */
    public function createRateLimitState(ResponseInterface $response): ?RateLimitState
    {
        $limit = $this->getHeaderValue($response, 'X-Discogs-Ratelimit');
        if ($limit === null || $limit < 1) {
            return null;
        }

        return new RateLimitState(
            $limit,
            $this->getHeaderValue($response, 'X-Discogs-Ratelimit-Remaining'),
            $this->getHeaderValue($response, 'X-Discogs-Ratelimit-Used'),
        );
    }

    private function getHeaderValue(ResponseInterface $response, string $name): ?int
    {
        $value = filter_var($response->getHeaderLine($name), FILTER_VALIDATE_INT);

        if (!is_int($value)) {
            return null;
        }

        return $value;
    }
}
