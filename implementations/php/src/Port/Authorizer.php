<?php
declare(strict_types=1);

namespace Period\EventCore\Port;

use Period\EventCore\Security\AccessRequest;

interface Authorizer
{
    /** Must answer false for everything it has no explicit rule for. */
    public function isAllowed(AccessRequest $request): bool;
}
