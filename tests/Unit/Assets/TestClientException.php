<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

/**
 * A request that got no response (eg. a network error). The code is the cURL error number, as webservco/http-client
 * gives it: 28 for a time out.
 */
final class TestClientException extends RuntimeException implements ClientExceptionInterface
{
}
