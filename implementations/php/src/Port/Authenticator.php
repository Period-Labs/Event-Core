<?php
declare(strict_types=1);

namespace Period\EventCore\Port;

use Period\EventCore\Security\AuthenticatedPrincipal;
use Period\EventCore\Security\Credential;

interface Authenticator
{
    /** @return AuthenticatedPrincipal|null null when the credential does not prove an identity */
    public function authenticate(Credential $credential): ?AuthenticatedPrincipal;
}
