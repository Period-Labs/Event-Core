<?php
declare(strict_types=1);

namespace Period\EventCore\Security;

use Period\EventCore\Reference\Reference;

/** One authorization question: may this principal perform this action on this resource in this context? */
final class AccessRequest
{
    /** @param array<string, string> $context facts of the request, e.g. event type and nature; claims, not proofs */
    public function __construct(
        public readonly AuthenticatedPrincipal $principal,
        public readonly Action $action,
        public readonly Reference $resource,
        public readonly array $context = [],
    ) {
    }
}
