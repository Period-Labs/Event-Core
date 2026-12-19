<?php
declare(strict_types=1);

namespace Period\EventCore\Graph;

use Period\EventCore\ErrorCode;
use Period\EventCore\Event\Event;
use Period\EventCore\Event\Nature;
use Period\EventCore\Event\RelationType;
use Period\EventCore\EventCoreException;
use Period\EventCore\Record\Record;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Reference\ReferenceKind;

/** Rules that need the referenced documents. Shared by set validation and by submission. */
final class ReferenceRules
{
    /** @var array<string, Reference> */
    private array $unresolved = [];

    public function __construct(private readonly Lookup $lookup, private readonly bool $allowUnresolved = false)
    {
    }

    /** @return list<Reference> in key order */
    public function unresolved(): array
    {
        ksort($this->unresolved, SORT_STRING);
        return array_values($this->unresolved);
    }

    public function checkEvent(Event $event): void
    {
        foreach ($event->relations as $relation) {
            $target = $this->resolve($relation->target);
            if (!$target instanceof Event) {
                continue;
            }
            if ($relation->type === RelationType::Realizes && $target->nature !== Nature::Planned) {
                throw new EventCoreException(ErrorCode::RelationConstraint, 'realizes must target a planned event');
            }
            if ($relation->type === RelationType::Corrects
                && !in_array($target->act(), [RelationType::Records, RelationType::Corrects], true)) {
                throw new EventCoreException(ErrorCode::RelationConstraint, 'corrects must target a recording or correcting event, or a record');
            }
        }
    }

    public function checkRecord(Record $record): void
    {
        $this->resolve($record->describes);
        $producer = $record->producedBy === null ? null : $this->resolve($record->producedBy);
        if ($record->revision === 1) {
            if ($producer instanceof Event && !$producer->hasRelation(RelationType::Records, $record->describes)) {
                throw new EventCoreException(ErrorCode::RecordConstraint, 'The producing event does not record the described event');
            }
            return;
        }
        $previousRef = Reference::record($record->id, $record->revision - 1);
        $previous = $this->lookup->findRecord($record->id, $record->revision - 1);
        if ($previous === null && !$this->allowUnresolved) {
            throw new EventCoreException(ErrorCode::RecordConstraint, 'The previous revision is missing');
        }
        if ($previous === null) {
            $this->unresolved[$previousRef->key()] = $previousRef;
        } elseif ($previous->describes->key() !== $record->describes->key()) {
            throw new EventCoreException(ErrorCode::RecordConstraint, 'All revisions of a record describe the same event');
        }
        if ($producer instanceof Event) {
            $corrects = $producer->hasRelation(RelationType::Corrects, $previousRef)
                || ($previous?->producedBy !== null && $producer->hasRelation(RelationType::Corrects, $previous->producedBy));
            // With the previous revision unresolved, its producer is unknown and only the act itself can be checked.
            if (!$corrects && !($previous === null && $producer->act() === RelationType::Corrects)) {
                throw new EventCoreException(ErrorCode::RecordConstraint, 'The producing event does not correct the previous revision');
            }
        }
    }

    private function resolve(Reference $ref): Event|Record|null
    {
        $found = match ($ref->kind) {
            ReferenceKind::Event => $this->lookup->findEvent((string) $ref->id),
            ReferenceKind::Record => $this->lookup->findRecord((string) $ref->id, (int) $ref->revision),
            default => null,
        };
        if ($found === null && in_array($ref->kind, [ReferenceKind::Event, ReferenceKind::Record], true)) {
            if (!$this->allowUnresolved) {
                throw new EventCoreException(ErrorCode::UnresolvedReference, "Unresolved {$ref->kind->value} '{$ref->id}'");
            }
            $this->unresolved[$ref->key()] = $ref;
        }
        return $found;
    }
}
