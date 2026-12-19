<?php
declare(strict_types=1);

namespace Period\EventCore\Security;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Reference\Reference;

/**
 * A verified identity. Only Authenticator adapters create it; no IO document decodes to it,
 * which is what separates a trusted principal from an actor named in input.
 */
final class AuthenticatedPrincipal
{
    public function __construct(public readonly Reference $actor)
    {
        if (!$actor->kind->isIdentifiedActor()) {
            throw new EventCoreException(ErrorCode::Unauthenticated, 'A principal must be an identified actor');
        }
    }
}
