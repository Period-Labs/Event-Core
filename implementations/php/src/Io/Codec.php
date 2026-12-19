<?php
declare(strict_types=1);

namespace Period\EventCore\Io;

use Period\EventCore\Attributes;
use Period\EventCore\ErrorCode;
use Period\EventCore\Event\Basis;
use Period\EventCore\Event\Event;
use Period\EventCore\Event\EventTime;
use Period\EventCore\Event\Nature;
use Period\EventCore\Event\Participant;
use Period\EventCore\Event\Provenance;
use Period\EventCore\Event\Relation;
use Period\EventCore\Event\RelationType;
use Period\EventCore\Record\Record;
use Period\EventCore\Record\Statement;
use Period\EventCore\Recording;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Reference\ReferenceKind;
use Period\EventCore\Time\EndState;
use Period\EventCore\Time\TimeExpression;
use Period\EventCore\Time\TimeKind;

/**
 * Wire representation of docs/event-core-io-contract-spec.md.
 * Decoding proves a document well-formed. It does not make its recorded_by or actor trustworthy.
 *
 * Objects are built in their own statement, not inside finish(...): PHP 8.1 and 8.3.6 corrupt memory when a
 * constructor throws inside a pending call whose arguments contain a first-class callable (8.4 and 8.5 do not).
 */
final class Codec
{
    public static function event(mixed $json, string $path = 'event'): Event
    {
        $r = new ObjectReader($json, $path);
        return $r->finish(self::eventFrom($r, $r->string('id'), static fn () => self::recording($r->take('recording'), $r->at('recording'))));
    }

    /**
     * @param string $id validated by Event
     * @param callable(): Recording $recording
     */
    public static function eventFrom(ObjectReader $r, string $id, callable $recording): Event
    {
        $type = $r->string('type');
        $nature = $r->enum('nature', Nature::class);
        $time = self::eventTime($r->take('time'), $r->at('time'));
        $members = [
            'actor' => $r->optional('actor', self::reference(...)),
            'subject' => $r->optional('subject', self::reference(...)),
            'participants' => $r->list('participants', self::participant(...)),
            'relations' => $r->list('relations', self::relation(...)),
            'provenance' => $r->optional('provenance', self::provenance(...)),
            'attributes' => $r->optional('attributes', self::attributes(...)) ?? new Attributes(),
        ];
        $recorded = $recording();
        $r->finish();
        return new Event($id, $type, $nature, $time, $recorded, ...$members);
    }

    public static function record(mixed $json, string $path = 'record'): Record
    {
        $r = new ObjectReader($json, $path);
        $made = new Record(
            $r->string('id'),
            $r->int('revision'),
            self::reference($r->take('describes'), $r->at('describes')),
            self::statement($r->take('statement'), $r->at('statement')),
            self::recording($r->take('recording'), $r->at('recording')),
            $r->optional('produced_by', self::reference(...)),
        );
        return $r->finish($made);
    }

    public static function statement(mixed $json, string $path): Statement
    {
        $r = new ObjectReader($json, $path);
        $made = new Statement(
            $r->optional('time', self::time(...)),
            $r->optional('attributes', self::attributes(...)) ?? new Attributes(),
        );
        return $r->finish($made);
    }

    public static function time(mixed $json, string $path): TimeExpression
    {
        $r = new ObjectReader($json, $path);
        $kind = $r->enum('kind', TimeKind::class, ErrorCode::InvalidTime);
        if ($kind === TimeKind::Unknown) {
            return $r->finish(TimeExpression::unknown());
        }
        $approximate = $r->bool('approximate', false);
        return $r->finish(match ($kind) {
            TimeKind::Instant => TimeExpression::instant($r->string('at'), $approximate),
            TimeKind::Interval => TimeExpression::interval($r->string('start'), $r->string('end'), $approximate),
            TimeKind::OpenInterval => TimeExpression::openInterval($r->string('start'), $r->enum('end_state', EndState::class), $approximate),
            TimeKind::Date => TimeExpression::date($r->string('date'), $approximate),
            TimeKind::DateRange => TimeExpression::dateRange($r->string('start'), $r->string('end'), $approximate),
            TimeKind::Local => TimeExpression::local($r->string('local'), $r->optionalString('zone'), $approximate),
            TimeKind::LocalInterval => TimeExpression::localInterval($r->string('start'), $r->string('end'), $r->optionalString('zone'), $approximate),
        });
    }

    public static function reference(mixed $json, string $path): Reference
    {
        $r = new ObjectReader($json, $path);
        $kind = $r->enum('kind', ReferenceKind::class, ErrorCode::InvalidReference);
        return $r->finish(match ($kind) {
            ReferenceKind::Event => Reference::event($r->string('id')),
            ReferenceKind::Record => Reference::record($r->string('id'), $r->int('revision')),
            ReferenceKind::Object => Reference::object($r->string('namespace'), $r->string('type'), $r->string('id')),
            ReferenceKind::Unknown => Reference::unknownActor(),
            ReferenceKind::Anonymous => Reference::anonymousActor(),
            default => Reference::actor($kind, $r->string('issuer'), $r->string('subject')),
        });
    }

    private static function eventTime(mixed $json, string $path): EventTime
    {
        $r = new ObjectReader($json, $path);
        $made = new EventTime(
            $r->optional('occurrence', self::time(...)),
            $r->optional('observed', self::time(...)),
            $r->optional('scheduled', self::time(...)),
        );
        return $r->finish($made);
    }

    private static function participant(mixed $json, string $path): Participant
    {
        $r = new ObjectReader($json, $path);
        $made = new Participant($r->string('role'), self::reference($r->take('ref'), $r->at('ref')));
        return $r->finish($made);
    }

    private static function relation(mixed $json, string $path): Relation
    {
        $r = new ObjectReader($json, $path);
        $made = new Relation(
            $r->enum('type', RelationType::class),
            self::reference($r->take('target'), $r->at('target')),
            $r->optionalString('label'),
        );
        return $r->finish($made);
    }

    private static function provenance(mixed $json, string $path): Provenance
    {
        $r = new ObjectReader($json, $path);
        $made = new Provenance($r->enum('basis', Basis::class), $r->list('sources', self::reference(...)));
        return $r->finish($made);
    }

    private static function recording(mixed $json, string $path): Recording
    {
        $r = new ObjectReader($json, $path);
        $made = new Recording($r->string('recorded_at'), self::reference($r->take('recorded_by'), $r->at('recorded_by')));
        return $r->finish($made);
    }

    private static function attributes(mixed $json, string $path): Attributes
    {
        if (!$json instanceof \stdClass) {
            return (new ObjectReader($json, $path))->finish();
        }
        return new Attributes(get_object_vars($json));
    }

    // ---- encoding: absent, empty and default members are omitted

    public static function encodeEvent(Event $e): array
    {
        return self::compact([
            'id' => $e->id,
            'type' => $e->type,
            'nature' => $e->nature->value,
            'time' => self::compact([
                'occurrence' => self::encodeTime($e->time->occurrence),
                'observed' => self::encodeTime($e->time->observed),
                'scheduled' => self::encodeTime($e->time->scheduled),
            ]),
            'actor' => self::encodeReference($e->actor),
            'subject' => self::encodeReference($e->subject),
            'participants' => array_map(static fn (Participant $p) => ['role' => $p->role, 'ref' => self::encodeReference($p->ref)], $e->participants),
            'relations' => array_map(static fn (Relation $r) => self::compact([
                'type' => $r->type->value, 'target' => self::encodeReference($r->target), 'label' => $r->label,
            ]), $e->relations),
            'provenance' => $e->provenance === null ? null : self::compact([
                'basis' => $e->provenance->basis->value, 'sources' => array_map(self::encodeReference(...), $e->provenance->sources),
            ]),
            'attributes' => $e->attributes->values,
            'recording' => self::encodeRecording($e->recording),
        ]);
    }

    public static function encodeRecord(Record $r): array
    {
        return self::compact([
            'id' => $r->id,
            'revision' => $r->revision,
            'describes' => self::encodeReference($r->describes),
            'produced_by' => self::encodeReference($r->producedBy),
            'statement' => self::compact(['time' => self::encodeTime($r->statement->time), 'attributes' => $r->statement->attributes->values]),
            'recording' => self::encodeRecording($r->recording),
        ]);
    }

    public static function encodeTime(?TimeExpression $t): ?array
    {
        if ($t === null) {
            return null;
        }
        $single = match ($t->kind) {
            TimeKind::Instant => 'at',
            TimeKind::Date => 'date',
            TimeKind::Local => 'local',
            default => 'start',
        };
        return self::compact([
            'kind' => $t->kind->value,
            $single => $t->start,
            'end' => $t->end,
            'end_state' => $t->endState?->value,
            'zone' => $t->zone,
            'approximate' => $t->approximate ?: null,
        ]);
    }

    public static function encodeReference(?Reference $r): ?array
    {
        if ($r === null) {
            return null;
        }
        return self::compact(match (true) {
            $r->kind->isActor() => ['kind' => $r->kind->value, 'issuer' => $r->authority, 'subject' => $r->id],
            default => ['kind' => $r->kind->value, 'namespace' => $r->authority, 'type' => $r->objectType, 'id' => $r->id, 'revision' => $r->revision],
        });
    }

    private static function encodeRecording(Recording $r): array
    {
        return ['recorded_at' => $r->recordedAt, 'recorded_by' => self::encodeReference($r->recordedBy)];
    }

    private static function compact(array $members): array
    {
        return array_filter($members, static fn ($v) => $v !== null && $v !== []);
    }
}
