<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Factory\Request;

use Fig\Http\Message\RequestMethodInterface;
use Override;
use Psr\Http\Message\RequestFactoryInterface as HttpRequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface;
use WebServCo\Discogs\Api\Client\Model\DataTransfer\Client\ClientSettings;

abstract class AbstractRequestFactory implements RequestFactoryInterface
{
    abstract protected function addAuthenticationHeader(RequestInterface $request): RequestInterface;

    public function __construct(
        private readonly HttpRequestFactoryInterface $requestFactory,
        private readonly ClientSettings $clientSettings,
    ) {
    }

    #[Override]
    public function createGetRequest(string $url): RequestInterface
    {
        $request = $this->requestFactory->createRequest(RequestMethodInterface::METHOD_GET, $url);

        $request = $this->addRequestHeaders($request);

        return $this->addAuthenticationHeader($request);
    }

    private function addRequestHeaders(RequestInterface $request): RequestInterface
    {
        return $request
            ->withHeader('Accept', $this->clientSettings->clientAccept)
            // Leave empty string, cURL will list all supported
            ->withHeader('Accept-Encoding', '')
            ->withHeader('User-Agent', $this->clientSettings->clientUserAgent);
    }
}
