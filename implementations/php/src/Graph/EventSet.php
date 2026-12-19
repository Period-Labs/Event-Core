<?php
declare(strict_types=1);

namespace Period\EventCore\Graph;

use Period\EventCore\ErrorCode;
use Period\EventCore\Event\Event;
use Period\EventCore\Event\RelationType;
use Period\EventCore\EventCoreException;
use Period\EventCore\Limits;
use Period\EventCore\Record\Record;
use Period\EventCore\Reference\Reference;

/** Events and record revisions examined together. Input order has no meaning. */
final class EventSet implements Lookup
{
    /** @var array<string, Event> */
    private array $events = [];
    /** @var array<string, Record> */
    private array $records = [];

    /**
     * @param list<Event> $events
     * @param list<Record> $records
     */
    public function __construct(array $events, array $records = [])
    {
        Limits::check(count($events), Limits::SET_ITEMS, 'events');
        Limits::check(count($records), Limits::SET_ITEMS, 'records');
        foreach ([...$events, ...$records] as $item) {
            $key = $item->reference()->key();
            if (isset($this->events[$key]) || isset($this->records[$key])) {
                throw new EventCoreException(ErrorCode::DuplicateId, "Duplicate {$item->reference()->kind->value} '{$item->id}'");
            }
            if ($item instanceof Event) {
                $this->events[$key] = $item;
            } else {
                $this->records[$key] = $item;
            }
        }
    }

    public function findEvent(string $id): ?Event
    {
        return $this->events[Reference::event($id)->key()] ?? null;
    }

    public function findRecord(string $id, int $revision): ?Record
    {
        return $this->records[Reference::record($id, $revision)->key()] ?? null;
    }

    /** @return list<Reference> references left unresolved (always empty unless $allowUnresolved) */
    public function validate(bool $allowUnresolved = false): array
    {
        $rules = new ReferenceRules($this, $allowUnresolved);
        foreach ($this->events as $event) {
            $rules->checkEvent($event);
        }
        foreach ($this->records as $record) {
            $rules->checkRecord($record);
        }
        $this->checkAcyclic();
        return $rules->unresolved();
    }

    /** Iterative depth-first search: chains may be as long as the set limit, which recursion would not survive. */
    private function checkAcyclic(): void
    {
        $edges = [];
        foreach ($this->events as $key => $event) {
            $edges[$key] = [];
            foreach ($event->relations as $relation) {
                if ($relation->type !== RelationType::RelatesTo) {
                    $edges[$key][] = $relation->target->key();
                }
            }
        }
        foreach ($this->records as $key => $record) {
            $edges[$key] = $record->producedBy === null ? [] : [$record->producedBy->key()];
        }
        $state = []; // 1 = on the current path, 2 = finished
        foreach (array_keys($edges) as $root) {
            $stack = isset($state[$root]) ? [] : [$root];
            while ($stack !== []) {
                $node = $stack[count($stack) - 1];
                $state[$node] ??= 1;
                $next = array_pop($edges[$node]);
                if ($next === null) {
                    $state[$node] = 2;
                    array_pop($stack);
                } elseif (($state[$next] ?? 0) === 1) {
                    throw new EventCoreException(ErrorCode::RelationCycle, 'Directed relations form a cycle');
                } elseif (isset($edges[$next]) && !isset($state[$next])) {
                    $stack[] = $next;
                }
            }
        }
    }
}
