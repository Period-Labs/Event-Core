<?php
declare(strict_types=1);

namespace Period\EventCore\Reference;

enum ReferenceKind: string
{
    case Event = 'event';
    case Record = 'record';
    case Object = 'object';
    case Person = 'person';
    case Organization = 'organization';
    case System = 'system';
    case Unknown = 'unknown';
    case Anonymous = 'anonymous';

    public function isIdentifiedActor(): bool
    {
        return in_array($this, [self::Person, self::Organization, self::System], true);
    }

    public function isActor(): bool
    {
        return $this->isIdentifiedActor() || $this === self::Unknown || $this === self::Anonymous;
    }
}
