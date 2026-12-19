<?php
declare(strict_types=1);

namespace Period\EventCore;

final class Limits
{
    public const LIST_ITEMS = 100;       // participants, relations, provenance sources, attributes
    public const SET_ITEMS = 10000;      // events, and separately records, in one set
    public const TEXT_CODE_POINTS = 4096;
    public const MAX_INTEGER = 9007199254740991; // 2^53 - 1: exact in every JSON implementation
    public const MAX_REVISION = 1000000;

    public static function check(int $count, int $max, string $what): void
    {
        if ($count > $max) {
            throw new EventCoreException(ErrorCode::LimitExceeded, "$what: $count exceeds the limit of $max");
        }
    }
}
