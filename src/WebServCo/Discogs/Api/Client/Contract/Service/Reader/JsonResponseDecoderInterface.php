<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Contract\Service\Reader;

use Psr\Http\Message\ResponseInterface;

interface JsonResponseDecoderInterface
{
    /**
     * The decoded body of a response with the status 200, for the readers.
     *
     * @throws \WebServCo\Discogs\Api\Client\Exception\ApiResponseException another status than 200 (the status is
     * the code, and the message has the `message` of the body when there is one), or a body that is not a JSON object
     * @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint
     * @return array<mixed>
     * @phpcs:enable
     */
    public function decode(ResponseInterface $response): array;
}
