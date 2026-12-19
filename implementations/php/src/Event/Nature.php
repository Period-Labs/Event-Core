<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

enum Nature: string
{
    case Actual = 'actual';
    case Planned = 'planned';
}
