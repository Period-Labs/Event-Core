<?php
declare(strict_types=1);

namespace Period\EventCore\Port;

use Period\EventCore\Event\Event;
use Period\EventCore\Graph\Lookup;
use Period\EventCore\Record\Record;

/** Append-only from the Core's view. How and where documents are kept is the adapter's decision. */
interface EventStore extends Lookup
{
    /**
     * Stores all given documents or none. Must itself reject an existing event ID or record revision
     * with duplicate_id, because only the store can decide that under concurrent writers.
     */
    public function append(?Event $event, ?Record $record): void;
}
