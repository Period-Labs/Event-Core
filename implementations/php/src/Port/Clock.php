<?php
declare(strict_types=1);

namespace Period\EventCore\Port;

interface Clock
{
    /** @return string RFC 3339 instant, second precision */
    public function now(): string;
}
