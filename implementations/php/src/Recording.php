<?php
declare(strict_types=1);

namespace Period\EventCore;

use Period\EventCore\Reference\Reference;
use Period\EventCore\Time\IsoTime;

/** Technical receipt metadata: when this system took the document in, and for which verified principal. */
final class Recording
{
    public readonly string $recordedAt;

    public function __construct(string $recordedAt, public readonly Reference $recordedBy)
    {
        if (!$recordedBy->kind->isIdentifiedActor()) {
            throw new EventCoreException(ErrorCode::InvalidReference, 'recorded_by must be an identified actor');
        }
        $this->recordedAt = IsoTime::instant($recordedAt);
    }
}
