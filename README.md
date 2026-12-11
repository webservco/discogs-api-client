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
| `Contract\Service\Time\TimeServiceInterface` | `Service\Time\TimeService` | Wall-clock time in fractional seconds since the Unix epoch, and sleep. A test can supply its own clock. |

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

- **The limit.** Discogs allows 60 requests a minute with credentials and 25 without. Every request from the same IP shares the count. It adds the requests in the current clock minute to the requests in the previous minute weighted by the fraction of the current minute remaining. A burst therefore starts draining at the next minute. In two dry runs on 2026-12-11, 130 requests paced by `v0.0.1` produced no 429s in 126.5 seconds, and 135 attempts paced by `v0.0.2` produced five 429s in 137.2 seconds. They reached 55 and 57 requests, respectively, in their busiest clock minute. The recorded counts and send times are in [the test fixtures](tests/Unit/Assets/Counts/).
- **The headers.** `X-Discogs-Ratelimit`, `-Remaining` and `-Used` give the values from before the request they answer. A 429 counts as a request, has a body of one newline, and has no `Retry-After`.
- **Pacing.** The client uses Discogs's last rate-limit headers. If the response leaves more than one request (its `-Remaining` minus one), the next request can go at once. Otherwise the client uses the first count in that minute to estimate how many requests from the previous minute are still draining. A count in the final five seconds is too late for that estimate. The client waits for one slot from the last send time when it fits inside the minute. Otherwise it waits for the next minute plus a half-second margin and a slot based on the estimated count at that boundary. The machine clock needs to be accurate to about half a second. A response without the headers or a request without a response leaves the last count and its send time in place. Several programs sharing an IP can read the same count and still get a 429. `getStatistics()` counts those responses.
- **Tries again.** A 429 is retried according to the rate-limit count, with an additional 60-second wait from the sixth attempt. A 500, 502, 503 or 504, or a client exception with code 28 (a cURL timeout), is retried subject to the same pacing. After at most 10 attempts the last response is returned or the last exception is thrown. Any other response is returned as it is. The constants are in `RateLimitedClientInterface`.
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
