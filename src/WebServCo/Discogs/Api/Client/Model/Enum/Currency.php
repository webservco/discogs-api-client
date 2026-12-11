<?php

declare(strict_types=1);

namespace WebServCo\Discogs\Api\Client\Model\Enum;

/**
 * The currencies that the Discogs API documentation lists for `curr_abbr`.
 */
enum Currency: string
{
    case AUD = 'AUD';
    case BRL = 'BRL';
    case CAD = 'CAD';
    case CHF = 'CHF';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case JPY = 'JPY';
    case MXN = 'MXN';
    case NZD = 'NZD';
    case SEK = 'SEK';
    case USD = 'USD';
    case ZAR = 'ZAR';
}
