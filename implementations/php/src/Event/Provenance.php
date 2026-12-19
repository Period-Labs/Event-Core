<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Limits;
use Period\EventCore\Reference\Reference;

/** On what grounds the event is asserted. */
final class Provenance
{
    /** @param list<Reference> $sources */
    public function __construct(public readonly Basis $basis, public readonly array $sources = [])
    {
        Limits::check(count($sources), Limits::LIST_ITEMS, 'provenance.sources');
        if ($basis === Basis::Derived && $sources === []) {
            throw new EventCoreException(ErrorCode::MissingField, 'Derived provenance must name its sources');
        }
    }
}
