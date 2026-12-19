<?php
declare(strict_types=1);

namespace Period\EventCore;

/** Lexical forms shared by the domain values. */
final class Text
{
    public static function id(string $value): string
    {
        return self::match('/\A[A-Za-z0-9][A-Za-z0-9._~-]{0,127}\z/', $value, 'identifier');
    }

    public static function name(string $value): string
    {
        return self::match('/\A(?=.{1,128}\z)[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)*\z/', $value, 'name');
    }

    public static function namespace(string $value): string
    {
        return self::match('/\A(?=.{1,128}\z)[a-z0-9]+([.-][a-z0-9]+)*\z/', $value, 'namespace');
    }

    /** Identifiers owned by another system: visible ASCII, never interpreted. */
    public static function opaque(string $value): string
    {
        return self::match('/\A[!-~]{1,255}\z/', $value, 'opaque identifier');
    }

    public static function free(string $value): string
    {
        return self::match('/\A.{0,' . Limits::TEXT_CODE_POINTS . '}\z/us', $value, 'text (UTF-8)');
    }

    private static function match(string $pattern, string $value, string $what): string
    {
        if (preg_match($pattern, $value) !== 1) {
            throw new EventCoreException(ErrorCode::InvalidValue, "Not a valid $what");
        }
        return $value;
    }
}
