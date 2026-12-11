# Discogs response samples

Real responses of the Discogs API, read by `ResponseSampleFactory`. Each sample is `<name>.headers.txt` (the status line and the headers) and its body, `<name>.json`, decompressed. The header lines end in CRLF, as sent, so `.gitattributes` keeps Git from normalizing the files.

The rate limit headers give the values from before the request they answer.

Captured on 2026-10-31, with the key and secret of an application:

| Sample | Status | What it shows |
|---|---|---|
| `rate-limit-1` | 200 | A release (5308512), with `x-discogs-ratelimit: 60`, `-remaining: 45` and `-used: 15` |
| `not-found-999999999` | 404 | A release id that does not exist: `{"message":"That release does not exist or may have been deleted."}`, with the rate limit headers |
| `rate-limit-exceeded` | 429 | A 429 of a release request: a body of one newline, `-remaining: 0`, `-used: 60`, and no `Retry-After` |
| `draft-36098194` | 200 | A draft release (`status` `Draft`), with no rating: `"rating": {"count": 0, "average": 0.0}` |

Captured on 2026-12-11, with a personal access token, a few seconds apart and in this order:

| Sample | Request | Status | What it shows |
|---|---|---|---|
| `marketplace-stats-eur-2144318` | `GET /marketplace/stats/2144318?curr_abbr=EUR` | 200 | Copies for sale: `{"num_for_sale":30,"lowest_price":{"value":2.38,"currency":"EUR"},"blocked_from_sale":false}` |
| `marketplace-stats-eur-5709266` | `GET /marketplace/stats/5709266?curr_abbr=EUR` | 200 | Nothing for sale: `num_for_sale` 0 and `lowest_price` null |
| `marketplace-stats-eur-draft-36098194` | `GET /marketplace/stats/36098194?curr_abbr=EUR` | 200 | A draft: the same as nothing for sale |
| `marketplace-stats-eur-not-found-999999999` | `GET /marketplace/stats/999999999?curr_abbr=EUR` | 404 | An id that does not exist: `{"message":"Release not found."}`, with the rate limit headers |
| `marketplace-stats-2144318` | `GET /marketplace/stats/2144318` | 200 | No `curr_abbr`: the price is in the currency of the account of the token, here EUR |
| `release-2144318` | `GET /releases/2144318` | 200 | A release with many ratings. Its bare `lowest_price` is 2.38: the price in EUR, the currency of the account |
| `release-eur-2144318` | `GET /releases/2144318?curr_abbr=EUR` | 200 | The same body as `release-2144318`, byte for byte: `curr_abbr` changes nothing here |

Responses that no sample has (a 401, a 500, 502, 503 or 504, a reply without the rate limit headers, another limit than 60, a body of another shape) are made by the tests themselves.

What isn't as Discogs sent it:

- In `rate-limit-1`, `release-2144318` and `release-eur-2144318`, the usernames of the `community` block (`contributors` and `submitter`) are `xxxxx`, in `resource_url` too.
- No sample has the `Set-Cookie` lines of the response.
