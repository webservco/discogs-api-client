<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Service\Client;

use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;

use function ctype_digit;
use function max;
use function str_replace;
use function trim;

use const DATE_RFC7231;
use const PHP_INT_MAX;

final class RetryAfterDelay
{
    private const array HTTP_DATE_FORMATS = [DATE_RFC7231, 'l, d-M-y H:i:s \G\M\T', 'D M j H:i:s Y'];

    public function read(string $header, float $now): ?float
    {
        $value = trim($header);
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            $seconds = (float) $value;

            // TimeService passes the delay to usleep as integer microseconds.
            return $seconds < (float) PHP_INT_MAX / 1000000.0
                ? $seconds
                : null;
        }
        $timestamp = $this->readDate($value);

        return $timestamp === null
            ? null
            : max(0.0, (float) $timestamp - $now);
    }

    private function readDate(string $value): ?int
    {
        try {
            $date = new DateTimeImmutable($value, new DateTimeZone('GMT'));
        } catch (DateMalformedStringException) {
            return null;
        }

        // Accept HTTP dates, including the obsolete form that pads a single-digit day with a space.
        $normalized = str_replace('  ', ' ', $value);
        foreach (self::HTTP_DATE_FORMATS as $format) {
            if ($date->format($format) === $normalized) {
                return $date->getTimestamp();
            }
        }

        return null;
    }
}
