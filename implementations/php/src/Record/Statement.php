<?php
declare(strict_types=1);

namespace Period\EventCore\Record;

use Period\EventCore\Attributes;
use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Time\TimeExpression;

/** What a record revision says about the described event. */
final class Statement
{
    public function __construct(public readonly ?TimeExpression $time = null, public readonly Attributes $attributes = new Attributes())
    {
        if ($time === null && $attributes->values === []) {
            throw new EventCoreException(ErrorCode::MissingField, 'A statement must say something');
        }
    }
}
