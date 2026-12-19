<?php
declare(strict_types=1);

namespace Period\EventCore\Adapter\InMemory;

use Period\EventCore\ErrorCode;
use Period\EventCore\Event\Event;
use Period\EventCore\EventCoreException;
use Period\EventCore\Port\EventStore;
use Period\EventCore\Record\Record;

/** For tests and examples: single process, nothing survives it. */
final class InMemoryEventStore implements EventStore
{
    /** @var array<string, Event> */
    private array $events = [];
    /** @var array<string, array<int, Record>> */
    private array $records = [];

    public function findEvent(string $id): ?Event
    {
        return $this->events[$id] ?? null;
    }

    public function findRecord(string $id, int $revision): ?Record
    {
        return $this->records[$id][$revision] ?? null;
    }

    public function append(?Event $event, ?Record $record): void
    {
        if (($event !== null && isset($this->events[$event->id]))
            || ($record !== null && isset($this->records[$record->id][$record->revision]))) {
            throw new EventCoreException(ErrorCode::DuplicateId, 'The identifier or revision already exists');
        }
        if ($event !== null) {
            $this->events[$event->id] = $event;
        }
        if ($record !== null) {
            $this->records[$record->id][$record->revision] = $record;
        }
    }
}
