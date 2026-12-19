<?php
declare(strict_types=1);

namespace Period\EventCore\Time;

enum TimeKind: string
{
    case Unknown = 'unknown';
    case Instant = 'instant';
    case Interval = 'interval';
    case OpenInterval = 'open_interval';
    case Date = 'date';
    case DateRange = 'date_range';
    case Local = 'local';
    case LocalInterval = 'local_interval';
}
