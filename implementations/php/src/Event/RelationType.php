<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

use Period\EventCore\Reference\ReferenceKind;

/** Direction is always: the event that carries the relation -> target. */
enum RelationType: string
{
    case Records = 'records';
    case Corrects = 'corrects';
    case Approves = 'approves';
    case Realizes = 'realizes';
    case RelatesTo = 'relates_to';

    /** Acts are performed by their actor personally, so a submitter cannot attribute them to someone else. */
    public function isAct(): bool
    {
        return in_array($this, [self::Records, self::Corrects, self::Approves], true);
    }

    /** @return list<ReferenceKind> */
    public function targetKinds(): array
    {
        return match ($this) {
            self::Records, self::Realizes => [ReferenceKind::Event],
            self::Corrects, self::Approves => [ReferenceKind::Event, ReferenceKind::Record],
            self::RelatesTo => [ReferenceKind::Event, ReferenceKind::Record, ReferenceKind::Object],
        };
    }
}
