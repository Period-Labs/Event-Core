<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

use Period\EventCore\Attributes;
use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Limits;
use Period\EventCore\Recording;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Text;
use Period\EventCore\Time\EndState;

/** An immutable assertion that something happened (actual) or is intended to happen (planned). */
final class Event
{
    /**
     * @param list<Participant> $participants
     * @param list<Relation> $relations
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly Nature $nature,
        public readonly EventTime $time,
        public readonly Recording $recording,
        public readonly ?Reference $actor = null,
        public readonly ?Reference $subject = null,
        public readonly array $participants = [],
        public readonly array $relations = [],
        public readonly ?Provenance $provenance = null,
        public readonly Attributes $attributes = new Attributes(),
    ) {
        Text::id($id);
        Text::name($type);
        if ($actor !== null && !$actor->kind->isActor()) {
            throw new EventCoreException(ErrorCode::InvalidReference, 'actor must be an actor reference');
        }
        Limits::check(count($participants), Limits::LIST_ITEMS, 'participants');
        Limits::check(count($relations), Limits::LIST_ITEMS, 'relations');
        $this->checkTime();
        $this->checkRelations();
    }

    public function reference(): Reference
    {
        return Reference::event($this->id);
    }

    /** The recording, correcting or approving this event consists of, if it is such an act. */
    public function act(): ?RelationType
    {
        foreach ($this->relations as $relation) {
            if ($relation->type->isAct()) {
                return $relation->type;
            }
        }
        return null;
    }

    public function hasRelation(RelationType $type, Reference $target): bool
    {
        foreach ($this->relations as $relation) {
            if ($relation->type === $type && $relation->target->key() === $target->key()) {
                return true;
            }
        }
        return false;
    }

    private function checkTime(): void
    {
        $t = $this->time;
        $planned = $this->nature === Nature::Planned;
        if ($planned ? ($t->occurrence !== null || $t->observed !== null) : $t->scheduled !== null) {
            throw new EventCoreException(ErrorCode::NatureTimeMismatch, $planned
                ? 'A planned event has only a scheduled time; what happened is a separate actual event'
                : 'An actual event has no scheduled time; the plan is a separate planned event');
        }
        if (($planned ? $t->scheduled : $t->occurrence) === null) {
            throw new EventCoreException(ErrorCode::MissingField, $planned
                ? "time.scheduled is required; state {\"kind\":\"unknown\"} if it is not known"
                : "time.occurrence is required; state {\"kind\":\"unknown\"} if it is not known");
        }
        if ($t->scheduled?->endState === EndState::Ongoing) {
            throw new EventCoreException(ErrorCode::NatureTimeMismatch, 'A plan cannot be ongoing');
        }
        foreach ([$t->occurrence, $t->observed] as $past) {
            if ($past?->isCertainlyAfter($this->recording->recordedAt)) {
                throw new EventCoreException(ErrorCode::FutureOccurrence, 'An actual event cannot lie after its recorded_at');
            }
        }
    }

    private function checkRelations(): void
    {
        $seen = [];
        $acts = [];
        foreach ($this->relations as $relation) {
            $type = $relation->type;
            if ($this->nature === Nature::Planned && $type !== RelationType::RelatesTo) {
                throw new EventCoreException(ErrorCode::RelationConstraint, "A planned event cannot carry '{$type->value}'");
            }
            if ($relation->target->key() === $this->reference()->key()) {
                throw new EventCoreException(ErrorCode::RelationConstraint, 'An event cannot relate to itself');
            }
            $key = $type->value . ' ' . ($relation->label ?? '') . ' ' . $relation->target->key();
            if (isset($seen[$key])) {
                throw new EventCoreException(ErrorCode::RelationConstraint, 'Duplicate relation');
            }
            $seen[$key] = true;
            if ($type->isAct()) {
                $acts[$type->value] = true;
            }
        }
        if (count($acts) > 1) {
            throw new EventCoreException(ErrorCode::RelationConstraint, 'Recording, correcting and approving are separate events');
        }
    }
}
