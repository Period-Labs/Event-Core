<?php
declare(strict_types=1);

namespace Period\EventCore\Io;

/** Canonical bytes (IO-06): members sorted by name, no insignificant whitespace, minimal escaping, UTF-8. */
final class CanonicalJson
{
    private const FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS;

    public static function encode(mixed $value): string
    {
        return json_encode(self::sort($value), self::FLAGS);
    }

    private static function sort(mixed $value): mixed
    {
        if ($value instanceof \stdClass) {
            $members = get_object_vars($value);
        } elseif (is_array($value) && !array_is_list($value)) {
            $members = $value;
        } else {
            return is_array($value) ? array_map(self::sort(...), $value) : $value;
        }
        ksort($members, SORT_STRING);
        return (object) array_map(self::sort(...), $members);
    }
}
