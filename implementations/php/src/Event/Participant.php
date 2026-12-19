<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Reference\ReferenceKind;
use Period\EventCore\Text;

final class Participant
{
    public function __construct(public readonly string $role, public readonly Reference $ref)
    {
        Text::name($role);
        if (!$ref->kind->isActor() && $ref->kind !== ReferenceKind::Object) {
            throw new EventCoreException(ErrorCode::InvalidReference, 'A participant must be an actor or an object');
        }
    }
}
