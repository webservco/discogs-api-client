# webservco/discogs-api-client

A PHP component/library. Please see [webservco/sandbox](https://webservco.github.io/sandbox/) for an example project using these types of components.

Sends requests to the Discogs API: the request headers with the Authorization header of `webservco/discogs-authentication`, the URLs, and a PSR-18 client that keeps to the rate limit and tries a request again after a failure.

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

Create one rate-limited client for the whole program, and send every request to Discogs through it: the client keeps the times of its own requests, so a second client would not know of them.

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
| `Contract\Service\Time\TimeServiceInterface` | `Service\Time\TimeService` | The clock and the sleep of the client. A test gives one of its own. |

Namespaces are relative to `WebServCo\Discogs\Api\Client\`. Without a contract: the settings factories (`Factory\Client\`), `Factory\Request\OAuthRequestFactoryFactory`, `Service\RateLimit\SlidingWindowRateLimiter` and `Factory\RateLimit\RateLimitStateFactory`.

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

From real responses (`tests/Unit/Assets/Responses/`).

- **The limit.** 60 requests a minute with credentials, 25 without. Discogs counts every request from one IP together, whatever the application or token: another program on the same server shares the count. A slot is free again 60 seconds after its request.
- **The headers.** `X-Discogs-Ratelimit`, `-Remaining` and `-Used` give the values from before the request they answer. A 429 has a body of one newline, and no `Retry-After`.
- **The window.** The client keeps the times of its requests of the last 60 seconds. When it holds the limit minus one, it sleeps until the oldest is 60.25 seconds old. The limit is the one of the last response that had the header; before the first, nothing waits. So a long run sends 59 requests a minute.
- **Other programs.** When the window did not wait, and the last response leaves one request or none (its `-Remaining` minus one, as the value is from before it), the client sleeps one slot: 60 seconds divided by the limit.
- **Tries again.** A 429 after 3 seconds, from the sixth try after 60 seconds. A 500, 502, 503 or 504, and a client exception with the code 28 (a cURL time out), at once. 10 tries at most; then the last response is returned, or the last exception thrown. Any other response is returned as it is. The numbers are the constants of `RateLimitedClientInterface`.
- **Logs.** Every sleep and every try again is logged at the level `debug`.
- **`webservco/http-client`.** Keep its debug mode off: in that mode it logs every request with its headers, the `Authorization` header too.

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
