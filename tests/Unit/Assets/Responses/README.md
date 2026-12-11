# Discogs response samples

Real responses of the Discogs API, captured on 2026-10-31 with an authenticated application, and read by `ResponseSampleFactory`. Each sample is `<name>.headers.txt` (the status line and the headers) and its body, `<name>.json`. The header lines end in CRLF, as sent, so `.gitattributes` keeps Git from normalizing the files.

The rate limit headers give the values from before the request they answer.

| Sample | Status | What it shows |
|---|---|---|
| `rate-limit-1` | 200 | A release (5308512), with `x-discogs-ratelimit: 60`, `-remaining: 45` and `-used: 15` |
| `not-found-999999999` | 404 | A release id that does not exist: `{"message":"That release does not exist or may have been deleted."}`, with the rate limit headers |
| `rate-limit-exceeded` | 429 | A 429 of a release request: a body of one newline, `-remaining: 0`, `-used: 60`, and no `Retry-After` |

Responses that no sample has (a 401, a 500, 502, 503 or 504, a reply without the rate limit headers, another limit than 60) are made by the tests themselves.

What isn't as Discogs sent it:

- In `rate-limit-1`, the usernames of the `community` block (`contributors` and `submitter`) are `xxxxx`, in `resource_url` too.
