# webservco/discogs-api-client

A PHP component/library. Please see [webservco/sandbox](https://webservco.github.io/sandbox/) for an example project using these types of components.

PHP client for the Discogs API. Fetch collections, release community data and marketplace statistics as typed objects, with the client handling rate limits and retries.

Pass in a PSR-18 HTTP client, a PSR-17 request factory and a PSR-3 logger. The `webservco/http-client` package supplies the client. For the request factory, use `webservco/http`. Settings factories read through the `webservco/configuration` getter. [PSR-18](https://www.php-fig.org/psr/psr-18/), [PSR-17](https://www.php-fig.org/psr/psr-17/), [PSR-3](https://www.php-fig.org/psr/psr-3/)

---

## Installation

```shell
composer require webservco/discogs-api-client
```

---

## Usage

This example uses a personal access token to fetch the marketplace statistics for release 249504 in EUR.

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
// For an application key and secret, use ConsumerService with ConsumerSettingsFactory.
// \WebServCo\DiscogsAuthentication\Contract\AuthorizationServiceInterface
$authorizationService = new PersonalService(
    new PersonalSettingsFactory($configurationGetter)->createPersonalSettings(),
);

// $httpClient: \Psr\Http\Client\ClientInterface, $logger: \Psr\Log\LoggerInterface
$client = new RateLimitedClientFactory($httpClient, $logger)->createRateLimitedClient();

// \WebServCo\Discogs\Api\Client\Contract\Service\Endpoint\ReleaseEndpointServiceInterface
$releaseEndpointService = new ReleaseEndpointService(
    $client,
    // $requestFactory: \Psr\Http\Message\RequestFactoryInterface
    new AuthenticatedRequestFactory($authorizationService, $requestFactory, $clientSettings),
    new UrlFactory($clientSettings),
);

// Returns a \Psr\Http\Message\ResponseInterface for any status.
$response = $releaseEndpointService->getMarketplaceStatistics(249504, Currency::EUR);
```

Use one rate-limited client per program. Send each Discogs request through it so the count carries over from one request to the next, starting with the first count Discogs sends.

### Typed results

```php
use WebServCo\Discogs\Api\Client\Service\Reader\JsonResponseDecoder;
use WebServCo\Discogs\Api\Client\Service\Reader\MarketplaceStatisticsReader;
use WebServCo\Discogs\Api\Client\Service\Reader\ReleaseCommunityReader;

// \WebServCo\Discogs\Api\Client\Contract\Service\Reader\JsonResponseDecoderInterface
$jsonResponseDecoder = new JsonResponseDecoder();

// Check the status before decoding if your code handles a 404. Any status other than 200 raises an
// \WebServCo\Discogs\Api\Client\Exception\ApiResponseException with the HTTP status as its code.
$statistics = $jsonResponseDecoder->decode($response);
// \WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\MarketplaceStatistics
$marketplaceStatistics = new MarketplaceStatisticsReader()->read($statistics);
// This example gives 30, 2.38, 'EUR', and false. When nothing is for sale, the count is 0 and the price is null.
$marketplaceStatistics->numForSale;
$marketplaceStatistics->lowestPrice?->value;
$marketplaceStatistics->lowestPrice?->currency;
$marketplaceStatistics->blockedFromSale;

// \WebServCo\Discogs\Api\Client\Model\DataTransfer\Result\ReleaseCommunity: have, want, ratingCount, ratingAverage.
$releaseCommunity = new ReleaseCommunityReader()->read(
    $jsonResponseDecoder->decode($releaseEndpointService->getRelease(249504)),
);
```

Decode the body once. The readers work from that array and name the field in an `ApiResponseException` if a required value is missing or has the wrong type. For example, `The response has no valid "community/have".`

### On behalf of a user

Use the access token from the Discogs login to make requests as that user.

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
$urls = new UrlFactory($clientSettings);
$response = $client->sendGetRequest($userRequestFactory, $urls->createUserUrl($username));
```

Use `sendGetRequest()` or an endpoint service with OAuth. Each attempt builds a request after any wait, so the OAuth service generates a new header even on retries. PSR-18 `sendRequest()` reuses the supplied request. Share the client across users and create a request factory for each token.

### Collection

```php
use WebServCo\Discogs\Api\Client\Service\Endpoint\CollectionEndpointService;
use WebServCo\Discogs\Api\Client\Service\Reader\CollectionReader;

$collection = new CollectionEndpointService($client, $userRequestFactory, $urls);
$reader = new CollectionReader();
$fields = $reader->readFields($jsonResponseDecoder->decodeAsObject($collection->getFields($username)));
$folders = $reader->readFolders($jsonResponseDecoder->decodeAsObject($collection->getFolders($username)));
$page = $reader->readItems($jsonResponseDecoder->decodeAsObject($collection->getItems($username, 1)));
```

`getItems($username, $page, $folderId = 0)` requests 100 copies in ascending order of date added. Folder 0 contains all copies. `CollectionPage` has the numeric `page`, `pages`, `perPage` and `items` (total) and the `releases` on this page. Use the numbers for pagination. The response can omit links.

`decodeAsObject()` keeps JSON objects distinct from lists, including an empty `releases` array. The reader keeps ordered dropdown options, textarea line counts, folder counts and each copy’s release ID, instance ID, folder ID, rating, date with its numeric offset, thumbnail and notes. Absent notes give an empty list. Note values retain whitespace and empty strings. A missing or invalid `date_added` fails the read. Keep private responses out of logs and fixtures.

---

## Contracts

| Interface | Implementation | Purpose |
| --- | --- | --- |
| `Contract\Factory\RequestFactoryInterface` | `Factory\Request\AuthenticatedRequestFactory`, `UnauthenticatedRequestFactory` | Builds GET requests with `Accept` and `User-Agent`. The authenticated factory adds `Authorization`. |
| `Contract\Factory\UrlFactoryInterface` | `Factory\Url\UrlFactory` | Builds URLs for collections, releases, user profiles and marketplace stats. |
| `Contract\Service\Client\RateLimitedClientInterface` | `Service\Client\RateLimitedClient` | Paces and retries PSR-18 requests and exposes the latest rate-limit headers and request statistics. Create it with `Factory\Client\RateLimitedClientFactory`. |
| `Contract\Service\Endpoint\CollectionEndpointServiceInterface` | `Service\Endpoint\CollectionEndpointService` | Fetches collection fields, folders or a page of copies. |
| `Contract\Service\Endpoint\ReleaseEndpointServiceInterface` | `Service\Endpoint\ReleaseEndpointService` | Fetches a release or its marketplace stats. |
| `Contract\Service\Reader\CollectionReaderInterface` | `Service\Reader\CollectionReader` | Reads lists of `CollectionField` and `CollectionFolder` objects and a `CollectionPage`. |
| `Contract\Service\Reader\JsonResponseDecoderInterface` | `Service\Reader\JsonResponseDecoder` | Decodes a 200 response with a JSON object into an array or `stdClass`. It throws `Exception\ApiResponseException` for other statuses or an invalid body, using the HTTP status as the exception code for a failed response and 0 for an unreadable 200 response. It includes the body's `message` field when present. |
| `Contract\Service\Reader\MarketplaceStatisticsReaderInterface` | `Service\Reader\MarketplaceStatisticsReader` | Reads the number for sale, the lowest price (a `Price` with a value and currency), and whether Discogs has blocked the release from sale. Returns `Model\DataTransfer\Result\MarketplaceStatistics`. |
| `Contract\Service\Reader\ReleaseCommunityReaderInterface` | `Service\Reader\ReleaseCommunityReader` | Reads the have and want counts, plus the number and average of ratings, into `Model\DataTransfer\Result\ReleaseCommunity`. |
| `Contract\Service\Time\TimeServiceInterface` | `Service\Time\TimeService` | Provides sleep and wall-clock time in fractional seconds since the Unix epoch. Tests can pass in their own clock. |

Names in this table are relative to `WebServCo\Discogs\Api\Client`. The settings factories live in `Factory\Client`, and the OAuth factory is `Factory\Request\OAuthRequestFactoryFactory`. The rate limiter and its state factory are `Service\RateLimit\HeaderRateLimiter` and `Factory\RateLimit\RateLimitStateFactory`. The readers share `Service\Reader\ValueReader`.

---

## Configuration

Set the keys for the credentials you use. Each settings factory reads its own keys.

```ini
[Discogs API]

DISCOGS_API_URL = 'https://api.discogs.com/'
DISCOGS_API_CLIENT_ACCEPT = 'application/vnd.discogs.v2.discogs+json'
; Identify your application in the User-Agent.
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

These notes come from the response samples in `tests/Unit/Assets/Responses/` and from API checks on 2026-11-16. The dated checks have no saved response.

### Rate limits

Discogs allows 60 requests per minute with credentials and 25 without. The count is shared by every program on the same IP.

This minute's requests count in full. Discogs also counts a fraction of the previous minute's requests, in proportion to how much time is left in the current one. A burst starts to drain when the minute ends.

The `X-Discogs-Ratelimit`, `X-Discogs-Ratelimit-Remaining` and `X-Discogs-Ratelimit-Used` headers show the count before the request that produced them. A 429 counts too. The recorded 429 response contains a single newline and omits `Retry-After`.

Both dry runs took place on 2026-12-11. The fixtures have the send times and counts. [Recorded dry runs](tests/Unit/Assets/Counts/)

| Client version | Attempts | Elapsed | 429 responses | Busiest clock minute |
| --- | ---: | ---: | ---: | ---: |
| `v0.0.1` | 130 | 126.5 s | 0 | 55 requests |
| `v0.0.2` | 135 | 137.2 s | 5 | 57 requests |

### Pacing and retries

Subtract one from `X-Discogs-Ratelimit-Remaining` to include the request you just sent. The client waits for a slot once there is one request left or fewer.

A fresh client uses the reported headroom. Once it reaches the reserve, it waits for the next clock minute because its first count can include traffic already sent in the current minute. After crossing a minute boundary, the client uses the first count of the new minute to estimate how many requests went out the minute before. It skips the estimate in the final five seconds. A slot is the time for one request to drop out of the count. If the slot fits in the same minute, the wait starts at the last send time. Otherwise the client waits until half a second into the next minute plus one slot. Keep the machine clock accurate to about half a second.

The last count and its send time stay in use when a response comes back without rate-limit headers or when the request gets no response. Two programs on the same IP can act on the same count and still hit a 429, which the client records in `getStatistics()`.

After a 429 the client honors `Retry-After` as a minimum delay. Without that header it waits for the next minute and enough time for quota to drain, or at least one full minute when the quota is unknown. The sixth attempt and later wait at least 60 seconds. The client also applies the delay before starting a new request after returning a final 429. The client retries HTTP 500, 502, 503 and 504 responses and cURL timeouts (client exception code 28), also subject to pacing. Other responses come back as received. The client returns the final response or throws the final exception when it reaches the 10-attempt limit in `RateLimitedClientInterface`.

Every wait and retry goes to the `debug` log. Keep debug mode off in `webservco/http-client`, since it logs the full request headers, including `Authorization`.

### Marketplace statistics

The marketplace response for release 2144318 was `{"num_for_sale": 30, "lowest_price": {"value": 2.38, "currency": "EUR"}, "blocked_from_sale": false}`. With no copies for sale, the docs specify `num_for_sale: null`. The sample has `num_for_sale: 0` and `lowest_price: null`. Drafts get the same response. These responses carry the rate-limit headers and count toward the limit.

A missing release gives a 404. The marketplace endpoint says `Release not found.` For the release endpoint, the message is `That release does not exist or may have been deleted.` Both count toward the limit.

Set `curr_abbr` to choose the currency of the marketplace price. If you leave it out, Discogs uses the account's buyer currency with a personal token (`marketplace-stats-2144318`). The unauthenticated check on 2026-11-16 returned USD.

### Release prices and community data

`GET /releases/{id}` includes `num_for_sale` and a numeric `lowest_price` with no currency field. The docs list `curr_abbr` for this endpoint. The release samples with and without it are byte for byte the same (`release-2144318`, `release-eur-2144318`). With a personal token, the price follows the account currency. Here it was 2.38 EUR, matching the marketplace stats from the same minute. The checks on 2026-11-16 returned USD both with an application key and secret and without credentials. For prices in a specific currency, use the marketplace endpoint with `curr_abbr`.

Read `community.have`, `community.want` and `community.rating` on the release itself. Drafts have these fields too. With no ratings, `count` is 0 and `average` is 0.0. The docs list `num_have` and `num_want` for `GET /releases/{id}/stats`. The check on 2026-11-16 returned only `{"is_offensive": false}`.

### Price suggestions

For price suggestions, call `GET /marketplace/price_suggestions/{id}` directly. On 2026-11-16 it returned 401 without credentials and 404 with an application key and secret. The 404 message was `You must fill out your seller settings first.` Discogs leaves both cases out of the endpoint docs.

---

## Development

```shell
# Start DDEV.
ddev start
# Install dependencies.
ddev c u
# Run the code checks.
ddev c c
# Turn on Xdebug for coverage, run the tests, then turn it off.
ddev xdebug on && ddev c test:dox; ddev xdebug off
```

---

## License

[MIT](LICENSE.md)
