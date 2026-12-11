<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use Fig\Http\Message\StatusCodeInterface;
use Override;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use WebServCo\Discogs\Api\Client\Contract\Service\Client\RateLimitedClientInterface;

use function ceil;
use function floor;

/**
 * Models Discogs's count by clock minute, including requests that receive a 429.
 */
final class MinuteCountHttpClient implements ClientInterface
{
    /**
     * @var array<int,int>
     */
    private array $requestsByMinute = [];

    public function __construct(
        private readonly TestTimeService $timeService,
        private readonly float $secondsPerRequest,
        private readonly int $limit = 60,
        private readonly TestResponseFactory $responseFactory = new TestResponseFactory(),
    ) {
    }

    /** @return array<int,int> */
    public function getRequestsByMinute(): array
    {
        return $this->requestsByMinute;
    }

    /**
     * Each request counts the same, regardless of its URL or method.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     * @suppress PhanUnusedPublicFinalMethodParameter
     */
    #[Override]
    // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $window = RateLimitedClientInterface::WINDOW_SECONDS;
        $now = $this->timeService->now();
        $minute = (int) floor($now / $window);
        $current = $this->requestsByMinute[$minute] ?? 0;
        $previous = $this->requestsByMinute[$minute - 1] ?? 0;
        $weight = ((float) ($minute + 1) * $window - $now) / $window;
        $used = (int) ceil((float) $current + (float) $previous * $weight);
        $this->requestsByMinute[$minute] = $current + 1;
        $this->timeService->advance($this->secondsPerRequest);

        if ($used >= $this->limit) {
            $response = $this->responseFactory->createResponse(
                StatusCodeInterface::STATUS_TOO_MANY_REQUESTS,
                $this->limit,
                $used,
            );

            return $response->withHeader('x-discogs-ratelimit-remaining', '0');
        }

        return $this->responseFactory->createResponse(StatusCodeInterface::STATUS_OK, $this->limit, $used);
    }
}
