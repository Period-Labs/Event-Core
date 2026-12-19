<?php
declare(strict_types=1);

namespace Period\EventCore\Time;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;

/**
 * Parses the Instant, CivilDate, LocalDateTime and Zone text forms of calendar-core-io/0.1 to one
 * canonical fixed-width spelling, so values of the same form compare chronologically as strings.
 */
final class IsoTime
{
    private const AREAS = 'Africa|America|Antarctica|Arctic|Asia|Atlantic|Australia|Europe|Indian|Pacific';
    private const MIN_EPOCH = -62135596800; // 0001-01-01T00:00:00Z
    private const MAX_EPOCH = 253402300799; // 9999-12-31T23:59:59Z

    public static function instant(string $text): string
    {
        if (!preg_match('/\A(.{19})(?:Z|([+-])(\d{2}):(\d{2}))\z/', $text, $m)) {
            throw self::invalid('Expected an RFC 3339 instant with second precision and Z or an offset');
        }
        $local = self::local($m[1]);
        $offset = 0;
        if (isset($m[2])) {
            if ((int) $m[3] > 23 || (int) $m[4] > 59) {
                throw self::invalid('Offset out of range');
            }
            $offset = ((int) $m[3] * 3600 + (int) $m[4] * 60) * ($m[2] === '-' ? -1 : 1);
        }
        $epoch = (new \DateTimeImmutable($local, new \DateTimeZone('UTC')))->getTimestamp() - $offset;
        if ($epoch < self::MIN_EPOCH || $epoch > self::MAX_EPOCH) {
            throw self::invalid('Instant out of range 0001-01-01T00:00:00Z..9999-12-31T23:59:59Z');
        }
        return gmdate('Y-m-d\TH:i:s\Z', $epoch);
    }

    public static function date(string $text): string
    {
        if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $text, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw self::invalid('Expected an existing date YYYY-MM-DD');
        }
        return $text;
    }

    public static function local(string $text): string
    {
        if (!preg_match('/\A(.{10})T(\d{2}):(\d{2})(?::(\d{2}))?\z/', $text, $m)
            || (int) $m[2] > 23 || (int) $m[3] > 59 || (int) ($m[4] ?? 0) > 59) {
            throw self::invalid('Expected a local date-time YYYY-MM-DDTHH:MM[:SS]');
        }
        return sprintf('%sT%s:%s:%s', self::date($m[1]), $m[2], $m[3], $m[4] ?? '00');
    }

    /** Checks the form only: whether the zone exists depends on tzdata, which Event Core does not carry. */
    public static function zone(string $text): string
    {
        if (strlen($text) > 128 || !preg_match('#\A(UTC|(' . self::AREAS . ')(/[A-Za-z0-9_+-]+)+)\z#', $text)) {
            throw self::invalid('Expected UTC or an Area/Location zone identifier');
        }
        return $text;
    }

    private static function invalid(string $message): EventCoreException
    {
        return new EventCoreException(ErrorCode::InvalidTime, $message);
    }
}
