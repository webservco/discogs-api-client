# webservco/discogs-api-client

A PHP component/library. Please see [webservco/sandbox](https://webservco.github.io/sandbox/) for an example project using these types of components.

Discogs API client: rate-limited requests with retries, and typed release and marketplace results.

- Requires: a [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client, a [PSR-17](https://www.php-fig.org/psr/psr-17/) request factory and a [PSR-3](https://www.php-fig.org/psr/psr-3/) logger. For the settings factories, the configuration getter of `webservco/configuration`.
- Related: `webservco/discogs-authentication` (the Authorization header, and the login), `webservco/http-client` (a PSR-18 client), `webservco/http` (a PSR-17 factory)

---

## Installation

```shell
composer require webservco/discogs-api-client
```

---

## Usage

```php
use WebServCo\Discogs\Api\Client\Factory\Client\Authorization\PersonalSettingsFactory;
use WebServCo\Discogs\Api\Client\Factory\Client\ClientSettingsFactory;
use WebServCo\Discogs\Api\Client\Factory\Client\RateLimitedClientFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\AuthenticatedRequestFactory;
use WebServCo\Discogs\Api\Client\Factory\Url\UrlFactory;
use WebServCo\Discogs\Api\Client\Model\Enum\Currency;
use WebServCo\Discogs\Api\Client\Service\Endpoint\ReleaseEndpointService;
use WebServCo\DiscogsAuthentication\Service\Authorization\PersonalService;

// $configurationGetter: \WebServCo\Configuration\Contract\ConfigurationGetterInterface
$clientSettings = new ClientSettingsFactory($configurationGetter)->createClientSettings();
// A personal access token. Or `ConsumerService`, with the `ConsumerSettingsFactory`: the application's key and secret.
// \WebServCo\DiscogsAuthentication\Contract\AuthorizationServiceInterface
$authorizationService = new PersonalService(
    new PersonalSettingsFactory($configurationGetter)->createPersonalSettings(),
);

// \WebServCo\Discogs\Api\Client\Contract\Service\Endpoint\ReleaseEndpointServiceInterface
$releaseEndpointService = new ReleaseEndpointService(
    // $httpClient: \Psr\Http\Client\ClientInterface, $logger: \Psr\Log\LoggerInterface
    new RateLimitedClientFactory($httpClient, $logger)->createRateLimitedClient(),
    // $requestFactory: \Psr\Http\Message\RequestFactoryInterface
    new AuthenticatedRequestFactory($authorizationService, $requestFactory, $clientSettings),
    new UrlFactory($clientSettings),
);

// \Psr\Http\Message\ResponseInterface, whatever its status.
$response = $releaseEndpointService->getMarketplaceStatistics(249504, Currency::EUR);
```

Create one rate-limited client for the whole program, and send every request to Discogs through it: a new client knows no count until its first response, and sends at once until then.

### Typed results

```php
use WebServCo\Discogs\Api\Client\Service\Reader\JsonResponseDecoder;
use WebServCo\Discogs\Api\Client\Service\Reader\MarketplaceStatisticsReader;
use WebServCo\Discogs\Api\Client\Service\Reader\ReleaseCommunityReader;

// \WebServCo\Discogs\Api\Client\Contract\Service\Reader\JsonResponseDecoderInterface
$jsonResponseDecoder = new JsonResponseDecoder();

// The body as an array. Another status than 200 is an \WebServCo\Discogs\Api\Client\Exception\ApiResponseException,
// with the status as its code: check the status first where a 404 is not an error.
$statistics = $jsonResponseDecoder->decode($response);
// \WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\MarketplaceStatistics
$marketplaceStatistics = new MarketplaceStatisticsReader()->read($statistics);
// 30, 2.38, 'EUR', false. With nothing for sale: 0, and no price.
$marketplaceStatistics->numForSale;
$marketplaceStatistics->lowestPrice?->value;
$marketplaceStatistics->lowestPrice?->currency;
$marketplaceStatistics->blockedFromSale;

// \WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\ReleaseCommunity: have, want, ratingCount, ratingAverage.
$releaseCommunity = new ReleaseCommunityReader()->read(
    $jsonResponseDecoder->decode($releaseEndpointService->getRelease(249504)),
);
```

The readers take the decoded body, so a program that reads more of a response decodes it once. A value that is missing, or of another type, is an `ApiResponseException` that names its key (`The response has no valid "community/have".`).

### On behalf of a user

```php
use WebServCo\Discogs\Api\Client\Factory\Client\Authorization\ConsumerSettingsFactory;
use WebServCo\Discogs\Api\Client\Factory\Request\OAuthRequestFactoryFactory;

$oauthRequestFactoryFactory = new OAuthRequestFactoryFactory(
    $requestFactory,
    $clientSettings,
    new ConsumerSettingsFactory($configurationGetter)->createConsumerSettings(),
);
// $accessToken: \WebServCo\DiscogsAuthentication\Model\DataTransfer\AccessToken, from the login.
// \WebServCo\Discogs\Api\Client\Contract\Factory\RequestFactoryInterface
$userRequestFactory = $oauthRequestFactoryFactory->createRequestFactory($accessToken);
$request = $userRequestFactory->createGetRequest(new UrlFactory($clientSettings)->createUserUrl($username));
```

---

## Contracts

| Interface | Implementation | Purpose |
| --- | --- | --- |
| `Contract\Factory\RequestFactoryInterface` | `Factory\Request\AuthenticatedRequestFactory`, `UnauthenticatedRequestFactory` | A GET request with `Accept`, `User-Agent` and, with credentials, the `Authorization` header. |
| `Contract\Factory\UrlFactoryInterface` | `Factory\Url\UrlFactory` | The URLs of a release, of a user, and of the marketplace statistics of a release. |
| `Contract\Service\Client\RateLimitedClientInterface` | `Service\Client\RateLimitedClient` | A PSR-18 client that waits as the rate limit asks and tries again; its counts, and the last rate limit headers. Created by `Factory\Client\RateLimitedClientFactory`. |
| `Contract\Service\Endpoint\ReleaseEndpointServiceInterface` | `Service\Endpoint\ReleaseEndpointService` | A release, and the marketplace statistics of a release. |
| `Contract\Service\Reader\JsonResponseDecoderInterface` | `Service\Reader\JsonResponseDecoder` | The body of a response with the status 200, as an array. Another status, or a body that is not a JSON object, is an `Exception\ApiResponseException`: its code is the status (0 for a body that cannot be read), and its message has the `message` of the body when there is one. |
| `Contract\Service\Reader\MarketplaceStatisticsReaderInterface` | `Service\Reader\MarketplaceStatisticsReader` | `Model\DataTransfer\Result\MarketplaceStatistics`: the number for sale, the lowest price (`Price`: its value and currency) and whether the release is blocked from sale. |
| `Contract\Service\Reader\ReleaseCommunityReaderInterface` | `Service\Reader\ReleaseCommunityReader` | `Model\DataTransfer\Result\ReleaseCommunity`: have, want, and the count and the average of the ratings. |
| `Contract\Service\Time\TimeServiceInterface` | `Service\Time\TimeService` | The clock and the sleep of the client. A test gives one of its own. |

Namespaces are relative to `WebServCo\Discogs\Api\Client\`. Without a contract: the settings factories (`Factory\Client\`), `Factory\Request\OAuthRequestFactoryFactory`, `Service\RateLimit\HeaderRateLimiter`, `Factory\RateLimit\RateLimitStateFactory` and `Service\Reader\ValueReader`, which the readers use.

---

## Configuration

Each settings factory reads only its own keys: set those of the kind of credentials you use.

```ini
[Discogs API]

DISCOGS_API_URL = 'https://api.discogs.com/'
DISCOGS_API_CLIENT_ACCEPT = 'application/vnd.discogs.v2.discogs+json'
; A name of your own, as Discogs asks.
DISCOGS_API_CLIENT_USER_AGENT = 'ExampleApplication/1.0 +https://example.com'
; PersonalSettingsFactory
DISCOGS_API_AUTHORIZATION_PERSONAL_ACCESS_TOKEN = 'token'
; ConsumerSettingsFactory, and OAuthSettingsFactory with the two keys below
DISCOGS_API_AUTHORIZATION_CONSUMER_KEY = 'key'
DISCOGS_API_AUTHORIZATION_CONSUMER_SECRET = 'secret'
DISCOGS_API_AUTHORIZATION_OAUTH_TOKEN = 'token'
DISCOGS_API_AUTHORIZATION_OAUTH_TOKEN_SECRET = 'secret'
```

---

## Notes

From real responses: the samples in `tests/Unit/Assets/Responses/`, and checks of 2026-11-16 that have no sample (marked so). Where they differ from the documentation, they win.

- **The limit.** 60 requests a minute with credentials, 25 without. Discogs counts every request from one IP together, whatever the application or token: another program on the same server shares the count. The count is a moving average over 60 seconds, as the documentation says, and it drains gradually. Measured on 2026-12-11, in a run of 130 requests (no sample): the 59th request, sent 23 seconds after the first, found `-Used` at 53, and the 60th, 37 seconds later, at 39. At the limit Discogs let through 34 requests in 37 seconds, about 55 a minute, and counted up to 22 requests more than the run had sent in the last 60 seconds: a burst stays in the count longer than 60 seconds.
- **The headers.** `X-Discogs-Ratelimit`, `-Remaining` and `-Used` give the values from before the request they answer. A 429 has a body of one newline, and no `Retry-After`.
- **Pacing.** The client goes by Discogs's count only: the headers of the last response that had them. Only that count sees the requests of every program on the IP, so the client keeps no count of its own. While the last response leaves more than one request (its `-Remaining` minus one, as the value is from before it), the next request goes at once. When it leaves one or none, the client sleeps one slot, 60 seconds divided by the limit, and sends: the response brings the new count. Before the first response with the headers nothing waits, and a response without them, or a request without a response, changes nothing. So from a quiet start about 59 requests go at once, and at the limit the run follows the count, about 55 a minute in the run above. Programs that send at the limit at the same moment can read the same count and get a 429: it is tried again (below), and `getStatistics()` counts the 429 answers.
- **Tries again.** A 429 after 3 seconds, from the sixth try after 60 seconds. A 500, 502, 503 or 504, and a client exception with the code 28 (a cURL time out), at once. 10 tries at most; then the last response is returned, or the last exception thrown. Any other response is returned as it is. The numbers are the constants of `RateLimitedClientInterface`.
- **Logs.** Every sleep and every try again is logged at the level `debug`.
- **`webservco/http-client`.** Keep its debug mode off: in that mode it logs every request with its headers, the `Authorization` header too.
- **Marketplace statistics.** `{"num_for_sale": 30, "lowest_price": {"value": 2.38, "currency": "EUR"}, "blocked_from_sale": false}`. With nothing for sale `num_for_sale` is 0, not null as the documentation says, and `lowest_price` is null. A draft answers the same as a release with nothing for sale. An id that does not exist is a 404, `{"message": "Release not found."}`: not the message of the release endpoint (`That release does not exist or may have been deleted.`). These responses have the rate limit headers, and count against the limit.
- **The currency.** `curr_abbr` sets the currency of the marketplace statistics. Without it the price is in the buyer currency of the account, with a personal access token (`marketplace-stats-2144318`), and in USD without credentials (2026-11-16, no sample).
- **The price of a release.** `GET /releases/{id}` has `num_for_sale` and a bare `lowest_price`: a number without its currency. `curr_abbr` changes nothing there, against the documentation: the responses with and without it are the same, byte for byte (`release-2144318`, `release-eur-2144318`). With a personal access token the price is in the currency of the account: 2.38, as in the EUR statistics of the same minute. Without credentials, and with the key and secret of an application, it is in USD (2026-11-16, no sample). So read prices from the marketplace statistics, with `curr_abbr`.
- **The community numbers.** `community.have`, `community.want` and `community.rating` (`count`, `average`) are on every release, a draft too. With no rating, `count` is 0 and `average` 0.0. `GET /releases/{id}/stats` has none of them, against the documentation, which shows `num_have` and `num_want`: it answers `{"is_offensive": false}` (2026-11-16, no sample).
- **Price suggestions.** `GET /marketplace/price_suggestions/{id}` answers 401 without credentials, and 404 with the key and secret of an application, `You must fill out your seller settings first.`; the documentation gives no status for these (2026-11-16, no sample). This component has no method for them.

---

## Development

```shell
# Start project.
ddev start
# Install dependencies.
ddev c u
# Run all validations.
ddev c c
# Run unit tests, with coverage (needs Xdebug, which DDEV leaves off).
ddev xdebug on && ddev c test:dox; ddev xdebug off
```

---

## License

[MIT](LICENSE.md)
