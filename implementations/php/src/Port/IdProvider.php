<?php
declare(strict_types=1);

namespace Period\EventCore\Port;

interface IdProvider
{
    /** @return string an identifier not used before for an event or a record */
    public function next(): string;
}
