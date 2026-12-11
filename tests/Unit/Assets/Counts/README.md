# Discogs rate-limit counts

Two dry runs on 2026-12-11 requested 130 release IDs each with an application key. The first used the sliding window of `v0.0.1` (130 requests). The second used the header-based pacing of `v0.0.2` (135 requests including five retries after a 429).

Each row contains the send time from the request log, in seconds since the start of the first clock minute and rounded to three decimal places. The status, limit, used and remaining columns come from the HTTP status line and the three rate-limit headers in the corresponding response log.
