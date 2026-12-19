<?php
declare(strict_types=1);

namespace Period\EventCore\Application;

use Period\EventCore\ErrorCode;
use Period\EventCore\Event\Event;
use Period\EventCore\EventCoreException;
use Period\EventCore\Graph\Lookup;
use Period\EventCore\Graph\ReferenceRules;
use Period\EventCore\Io\Codec;
use Period\EventCore\Io\ObjectReader;
use Period\EventCore\Port\Authenticator;
use Period\EventCore\Port\Authorizer;
use Period\EventCore\Port\Clock;
use Period\EventCore\Port\EventStore;
use Period\EventCore\Port\IdProvider;
use Period\EventCore\Record\Record;
use Period\EventCore\Recording;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Security\AccessRequest;
use Period\EventCore\Security\Action;
use Period\EventCore\Security\AuthenticatedPrincipal;
use Period\EventCore\Security\Credential;
use Period\EventCore\Security\DenyAllAuthorizer;

/**
 * The boundary at which untrusted drafts become stored documents.
 * Order matters: authenticate, check form, authorize, and only then look at stored data,
 * so a caller without permission cannot learn which identifiers exist.
 */
final class SubmissionService
{
    public function __construct(
        private readonly Authenticator $authenticator,
        private readonly EventStore $store,
        private readonly Clock $clock,
        private readonly IdProvider $ids,
        private readonly Authorizer $authorizer = new DenyAllAuthorizer(),
    ) {
    }

    /**
     * @param mixed $input {"event"?: draft, "record"?: draft}, at least one; stored together or not at all
     * @return array{event: ?Event, record: ?Record}
     */
    public function submit(Credential $credential, mixed $input): array
    {
        $principal = $this->authenticate($credential);
        $recording = new Recording($this->clock->now(), $principal->actor);
        $in = new ObjectReader($input, 'input');
        $event = $in->optional('event', fn (mixed $v, string $p) => $this->draftEvent($v, $p, $recording));
        $record = $in->optional('record', fn (mixed $v, string $p) => $this->draftRecord($v, $p, $recording, $event));
        $in->finish();
        if ($event === null && $record === null) {
            throw new EventCoreException(ErrorCode::MissingField, 'Submit an event, a record, or both');
        }

        if ($event !== null) {
            $this->authorizeEvent($principal, $event);
        }
        if ($record !== null) {
            $this->authorize($principal, Action::CreateRecord, $record->describes, ['revision' => (string) $record->revision]);
        }

        $rules = new ReferenceRules($this->lookupWith($event));
        if ($event !== null) {
            $rules->checkEvent($event);
        }
        if ($record !== null) {
            $rules->checkRecord($record);
        }
        $this->store->append($event, $record);
        return ['event' => $event, 'record' => $record];
    }

    public function readEvent(Credential $credential, string $id): Event
    {
        $this->authorize($this->authenticate($credential), Action::ReadEvent, Reference::event($id));
        return $this->store->findEvent($id) ?? throw new EventCoreException(ErrorCode::NotFound, 'No such event');
    }

    public function readRecord(Credential $credential, string $id, int $revision): Record
    {
        $this->authorize($this->authenticate($credential), Action::ReadRecord, Reference::record($id, $revision));
        return $this->store->findRecord($id, $revision) ?? throw new EventCoreException(ErrorCode::NotFound, 'No such record revision');
    }

    private function authenticate(Credential $credential): AuthenticatedPrincipal
    {
        return $this->authenticator->authenticate($credential)
            ?? throw new EventCoreException(ErrorCode::Unauthenticated, 'The credential was not accepted');
    }

    private function draftEvent(mixed $json, string $path, Recording $recording): Event
    {
        $r = new ObjectReader($json, $path);
        $this->rejectServerAssigned($r, 'recording');
        return Codec::eventFrom($r, $r->optionalString('id') ?? $this->ids->next(), static fn () => $recording);
    }

    private function draftRecord(mixed $json, string $path, Recording $recording, ?Event $event): Record
    {
        $r = new ObjectReader($json, $path);
        $this->rejectServerAssigned($r, 'recording');
        $this->rejectServerAssigned($r, 'produced_by');
        return $r->finish(new Record(
            $r->optionalString('id') ?? $this->ids->next(),
            $r->int('revision'),
            Codec::reference($r->take('describes'), $r->at('describes')),
            Codec::statement($r->take('statement'), $r->at('statement')),
            $recording,
            $event?->reference(),
        ));
    }

    private function rejectServerAssigned(ObjectReader $r, string $key): void
    {
        if ($r->has($key)) {
            throw new EventCoreException(ErrorCode::ServerAssignedField, "{$r->at($key)} is assigned here and cannot be submitted");
        }
    }

    private function authorizeEvent(AuthenticatedPrincipal $principal, Event $event): void
    {
        if ($event->act() !== null && $event->actor?->identifiesSameAs($principal->actor) !== true) {
            throw new EventCoreException(ErrorCode::ActorMismatch, 'The actor of a recording, correcting or approving event must be the authenticated principal');
        }
        $context = ['event_type' => $event->type, 'nature' => $event->nature->value];
        $this->authorize($principal, Action::CreateEvent, $event->reference(), $context);
        foreach ($event->relations as $relation) {
            $this->authorize($principal, Action::forRelation($relation->type), $relation->target, $context);
        }
    }

    /** @param array<string, string> $context */
    private function authorize(AuthenticatedPrincipal $principal, Action $action, Reference $resource, array $context = []): void
    {
        if (!$this->authorizer->isAllowed(new AccessRequest($principal, $action, $resource, $context))) {
            throw new EventCoreException(ErrorCode::Forbidden, "Not allowed: {$action->value}");
        }
    }

    /** The store as it will be once $event is in it, so a record can name the event submitted with it. */
    private function lookupWith(?Event $event): Lookup
    {
        return new class($this->store, $event) implements Lookup {
            public function __construct(private readonly Lookup $store, private readonly ?Event $event)
            {
            }

            public function findEvent(string $id): ?Event
            {
                return $this->event?->id === $id ? $this->event : $this->store->findEvent($id);
            }

            public function findRecord(string $id, int $revision): ?Record
            {
                return $this->store->findRecord($id, $revision);
            }
        };
    }
}
