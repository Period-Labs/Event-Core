<?php
declare(strict_types=1);

namespace Period\EventCore\Adapter\CalendarCore;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Io\Codec;
use Period\EventCore\Io\ObjectReader;
use Period\EventCore\Time\TimeExpression;
use Period\EventCore\Time\TimeKind;

/**
 * Projects a time expression onto the value types of calendar-core-io/0.1
 * (docs/event-core-calendar-core-mapping-spec.md). Uses the published text forms only, no Calendar Core code.
 */
final class TimeProjection
{
    /** @return array<string, callable(ObjectReader): array> */
    public static function handlers(): array
    {
        return ['calendar_core.project' => static function (ObjectReader $in): array {
            $time = Codec::time($in->take('time'), 'input.time');
            $allowLoss = $in->bool('allow_loss', false);
            $in->finish();
            return self::project($time, $allowLoss);
        }];
    }

    /** @return array{target: string, value: string|array, losses: list<string>} */
    public static function project(TimeExpression $t, bool $allowLoss = false): array
    {
        $range = ['start' => $t->start, 'end' => $t->end];
        $zoned = static fn (?string $local): array => ['local' => $local, 'zone' => $t->zone];
        [$target, $value] = match ($t->kind) {
            TimeKind::Unknown => throw new EventCoreException(ErrorCode::NotConvertible, 'An unknown time has no calendar value'),
            TimeKind::Instant, TimeKind::OpenInterval => ['Instant', $t->start],
            TimeKind::Interval => ['Interval', $range],
            TimeKind::Date => ['CivilDate', $t->start],
            TimeKind::DateRange => ['DateRange', $range],
            TimeKind::Local => $t->zone === null ? ['LocalDateTime', $t->start] : ['ZoneResolveInput', $zoned($t->start)],
            TimeKind::LocalInterval => $t->zone === null
                ? throw new EventCoreException(ErrorCode::NotConvertible, 'Calendar Core has no range of local times without a zone')
                : ['ZoneResolveInputPair', ['start' => $zoned($t->start), 'end' => $zoned($t->end)]],
        };
        $losses = array_keys(array_filter([
            'approximate' => $t->approximate,
            'open_end' => $t->kind === TimeKind::OpenInterval,
        ]));
        if ($losses !== [] && !$allowLoss) {
            throw new EventCoreException(ErrorCode::InformationLoss, 'The projection would drop: ' . implode(', ', $losses));
        }
        return ['target' => $target, 'value' => $value, 'losses' => $losses];
    }
}
