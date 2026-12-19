<?php
declare(strict_types=1);

namespace Period\EventCore\Record;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Recording;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Reference\ReferenceKind;

/** One immutable revision of a description of an event. Corrections add revisions; nothing is overwritten. */
final class Record
{
    public function __construct(
        public readonly string $id,
        public readonly int $revision,
        public readonly Reference $describes,
        public readonly Statement $statement,
        public readonly Recording $recording,
        public readonly ?Reference $producedBy = null,
    ) {
        Reference::record($id, $revision);
        foreach ([$describes, $producedBy] as $ref) {
            if ($ref !== null && $ref->kind !== ReferenceKind::Event) {
                throw new EventCoreException(ErrorCode::InvalidReference, 'describes and produced_by must reference events');
            }
        }
        if ($revision > 1 && $producedBy === null) {
            throw new EventCoreException(ErrorCode::RecordConstraint, 'A later revision must name the correcting event');
        }
    }

    public function reference(): Reference
    {
        return Reference::record($this->id, $this->revision);
    }
}
