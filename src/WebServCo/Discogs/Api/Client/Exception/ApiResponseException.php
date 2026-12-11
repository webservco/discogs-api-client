<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Exception;

use RuntimeException;

/**
 * A response that cannot be read: another status than 200, a body that is not a JSON object, or a value that is
 * missing or of another type.
 *
 * The code is the HTTP status when it is not 200 (eg. 404, 429), and 0 otherwise. The message has the `message` of
 * the body when Discogs sent one, or names the key of the value that could not be read.
 */
final class ApiResponseException extends RuntimeException
{
}
