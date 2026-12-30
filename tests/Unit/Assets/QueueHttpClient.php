<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use LogicException;
use Override;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

use function array_shift;
use function count;

/**
 * HTTP client that answers from a list, so tests never reach the network. Each request moves the test clock by the
 * time a response takes.
 *
 * An unexpected extra request is a logic error, which no code under test catches.
 */
final class QueueHttpClient implements ClientInterface
{
    /**
     * @var array<int,\Psr\Http\Message\RequestInterface>
     */
    private array $requests = [];

    /**
     * @param array<int,\Psr\Http\Client\ClientExceptionInterface|\Psr\Http\Message\ResponseInterface> $queue
     */
    public function __construct(
        private array $queue,
        private readonly ?TestTimeService $timeService = null,
        private readonly float $secondsPerRequest = 0.0,
    ) {
    }

    public function getLastRequest(): RequestInterface
    {
        $request = $this->requests[count($this->requests) - 1] ?? null;
        if ($request === null) {
            throw new LogicException('No request was sent.');
        }

        return $request;
    }

    /**
     * @return array<int,\Psr\Http\Message\RequestInterface>
     */
    public function getRequests(): array
    {
        return $this->requests;
    }

    public function getRequestCount(): int
    {
        return count($this->requests);
    }

    #[Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $this->timeService?->advance($this->secondsPerRequest);

        $next = array_shift($this->queue);
        if ($next === null) {
            throw new LogicException('More requests than expected.');
        }

        if ($next instanceof ClientExceptionInterface) {
            throw $next;
        }

        return $next;
    }
}
