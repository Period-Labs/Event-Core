<?php
declare(strict_types=1);

namespace Period\EventCore\Time;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;

/** What is known about a time, in the precision in which it is known. Ranges are half-open [start, end). */
final class TimeExpression
{
    /** $start holds the only value of the single-valued kinds (instant, date, local). */
    private function __construct(
        public readonly TimeKind $kind,
        public readonly ?string $start = null,
        public readonly ?string $end = null,
        public readonly ?string $zone = null,
        public readonly ?EndState $endState = null,
        public readonly bool $approximate = false,
    ) {
        if ($end !== null && $start >= $end) {
            throw new EventCoreException(ErrorCode::InvalidTime, 'A range requires start < end');
        }
    }

    public static function unknown(): self
    {
        return new self(TimeKind::Unknown);
    }

    public static function instant(string $at, bool $approximate = false): self
    {
        return new self(TimeKind::Instant, IsoTime::instant($at), approximate: $approximate);
    }

    public static function interval(string $start, string $end, bool $approximate = false): self
    {
        return new self(TimeKind::Interval, IsoTime::instant($start), IsoTime::instant($end), approximate: $approximate);
    }

    public static function openInterval(string $start, EndState $endState, bool $approximate = false): self
    {
        return new self(TimeKind::OpenInterval, IsoTime::instant($start), endState: $endState, approximate: $approximate);
    }

    public static function date(string $date, bool $approximate = false): self
    {
        return new self(TimeKind::Date, IsoTime::date($date), approximate: $approximate);
    }

    public static function dateRange(string $start, string $end, bool $approximate = false): self
    {
        return new self(TimeKind::DateRange, IsoTime::date($start), IsoTime::date($end), approximate: $approximate);
    }

    public static function local(string $local, ?string $zone = null, bool $approximate = false): self
    {
        return new self(TimeKind::Local, IsoTime::local($local), zone: $zone === null ? null : IsoTime::zone($zone), approximate: $approximate);
    }

    public static function localInterval(string $start, string $end, ?string $zone = null, bool $approximate = false): self
    {
        return new self(TimeKind::LocalInterval, IsoTime::local($start), IsoTime::local($end), $zone === null ? null : IsoTime::zone($zone), approximate: $approximate);
    }

    /**
     * True only when the expression certainly reaches past $instant (canonical form). Dates and local
     * times would need zone rules to decide, and approximate values are not exact, so they never do.
     */
    public function isCertainlyAfter(string $instant): bool
    {
        if ($this->approximate) {
            return false;
        }
        return match ($this->kind) {
            TimeKind::Instant, TimeKind::OpenInterval => $this->start > $instant,
            TimeKind::Interval => $this->end > $instant,
            default => false,
        };
    }
}
