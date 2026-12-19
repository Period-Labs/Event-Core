<?php
declare(strict_types=1);

namespace Period\EventCore\Graph;

use Period\EventCore\Event\Event;
use Period\EventCore\Record\Record;

interface Lookup
{
    public function findEvent(string $id): ?Event;

    public function findRecord(string $id, int $revision): ?Record;
}
