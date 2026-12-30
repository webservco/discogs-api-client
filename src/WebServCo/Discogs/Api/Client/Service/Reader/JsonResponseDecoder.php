<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Reader;

use Fig\Http\Message\StatusCodeInterface;
use JsonException;
use Override;
use Psr\Http\Message\ResponseInterface;
use stdClass;
use WebServCo\Discogs\Api\Client\Contract\Service\Reader\JsonResponseDecoderInterface;
use WebServCo\Discogs\Api\Client\Exception\ApiResponseException;

use function is_array;
use function is_string;
use function json_decode;
use function ltrim;
use function rtrim;
use function sprintf;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;

final readonly class JsonResponseDecoder implements JsonResponseDecoderInterface
{
    #[Override]
    public function decodeAsObject(ResponseInterface $response): stdClass
    {
        try {
            $data = json_decode($this->readBody($response), false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ApiResponseException('The response is not JSON.', 0, $exception);
        }

        if (!$data instanceof stdClass) {
            throw new ApiResponseException('The response is not a JSON object.');
        }

        return $data;
    }

    // Decoded JSON holds values of any type.
    // @phpcs:disable SlevomatCodingStandard.TypeHints.DisallowMixedTypeHint.DisallowedMixedTypeHint

    /**
     * @return array<mixed>
     */
    #[Override]
    public function decode(ResponseInterface $response): array
    {
        return $this->decodeObject($this->readBody($response));
    }

    private function readBody(ResponseInterface $response): string
    {
        $body = (string) $response->getBody();
        $statusCode = $response->getStatusCode();
        if ($statusCode !== StatusCodeInterface::STATUS_OK) {
            throw new ApiResponseException(
                rtrim(sprintf('HTTP %d. %s', $statusCode, $this->readMessage($body))),
                $statusCode,
            );
        }

        return $body;
    }

    /**
     * @return array<mixed>
     */
    private function decodeObject(string $body): array
    {
        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ApiResponseException('The response is not JSON.', 0, $exception);
        }

        // `{}` and `[]` both decode to an empty array: only a body that starts with `{` is an object.
        if (!is_array($data) || !str_starts_with(ltrim($body), '{')) {
            throw new ApiResponseException('The response is not a JSON object.');
        }

        return $data;
    }

    /**
     * The `message` of an error body (`{"message": "Release not found."}`). A 429 has a body of one newline, and an
     * error of a proxy can be HTML: then there is none.
     */
    private function readMessage(string $body): string
    {
        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return '';
        }

        if (!is_array($data)) {
            return '';
        }

        $message = $data['message'] ?? null;
        if (!is_string($message)) {
            return '';
        }

        return $message;
    }

    // @phpcs:enable
}
