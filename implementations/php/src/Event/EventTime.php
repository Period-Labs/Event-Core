<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

use Period\EventCore\Time\TimeExpression;

/** The distinct times of one event. The recording time is deliberately not among them (see Recording). */
final class EventTime
{
    public function __construct(
        public readonly ?TimeExpression $occurrence = null,
        public readonly ?TimeExpression $observed = null,
        public readonly ?TimeExpression $scheduled = null,
    ) {
    }
}
