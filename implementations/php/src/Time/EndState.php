<?php
declare(strict_types=1);

namespace Period\EventCore\Time;

/** Why an open interval has no end: still in progress when recorded, or ended at an unknown time. */
enum EndState: string
{
    case Ongoing = 'ongoing';
    case Unknown = 'unknown';
}
