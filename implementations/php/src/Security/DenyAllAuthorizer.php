<?php
declare(strict_types=1);

namespace Period\EventCore\Security;

use Period\EventCore\Port\Authorizer;

/** The policy in force until an application supplies one. */
final class DenyAllAuthorizer implements Authorizer
{
    public function isAllowed(AccessRequest $request): bool
    {
        return false;
    }
}
