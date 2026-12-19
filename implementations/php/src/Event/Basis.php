<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

enum Basis: string
{
    case Observed = 'observed';
    case Reported = 'reported';
    case Derived = 'derived';
    case Imported = 'imported';
}
