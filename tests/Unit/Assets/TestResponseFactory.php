<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use Psr\Http\Message\ResponseInterface;
use WebServCo\Http\Factory\Message\Response\ResponseFactory;
use WebServCo\Http\Factory\Message\Stream\StreamFactory;
use WebServCo\Http\Service\Message\Response\StatusCodeService;

/**
 * Responses that no sample has: another status, another limit, no rate limit headers, another body.
 */
final readonly class TestResponseFactory
{
    /**
     * With the rate limit headers when a limit is given: `remaining` is `limit - used`, both from before the request.
     */
    public function createResponse(int $statusCode, ?int $limit = null, int $used = 0): ResponseInterface
    {
        $response = new ResponseFactory(new StatusCodeService(), new StreamFactory())->createResponse($statusCode);
        if ($limit === null) {
            return $response;
        }

        return $response
            ->withHeader('x-discogs-ratelimit', (string) $limit)
            ->withHeader('x-discogs-ratelimit-remaining', (string) ($limit - $used))
            ->withHeader('x-discogs-ratelimit-used', (string) $used);
    }

    /**
     * A body that no sample has: another shape, or an error page.
     */
    public function createResponseWithBody(int $statusCode, string $body): ResponseInterface
    {
        $streamFactory = new StreamFactory();

        return new ResponseFactory(new StatusCodeService(), $streamFactory)
            ->createResponse($statusCode)
            ->withBody($streamFactory->createStream($body));
    }
}
