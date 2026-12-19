<?php
declare(strict_types=1);

namespace Period\EventCore\Security;

use Period\EventCore\Event\RelationType;

enum Action: string
{
    case CreateEvent = 'event.create';
    case ReadEvent = 'event.read';
    case RecordEvent = 'event.record';
    case Correct = 'event.correct';
    case Approve = 'event.approve';
    case Relate = 'event.relate';
    case CreateRecord = 'record.create';
    case ReadRecord = 'record.read';

    public static function forRelation(RelationType $type): self
    {
        return match ($type) {
            RelationType::Records => self::RecordEvent,
            RelationType::Corrects => self::Correct,
            RelationType::Approves => self::Approve,
            RelationType::Realizes, RelationType::RelatesTo => self::Relate,
        };
    }
}
