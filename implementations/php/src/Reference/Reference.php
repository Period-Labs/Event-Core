<?php
declare(strict_types=1);

namespace Period\EventCore\Reference;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Limits;
use Period\EventCore\Text;

/** A typed pointer. It says what is meant, never that the target exists or that the reference was verified. */
final class Reference
{
    private function __construct(
        public readonly ReferenceKind $kind,
        public readonly ?string $id = null,        // event, record, object id; actor subject
        public readonly ?string $authority = null, // object namespace; actor issuer
        public readonly ?string $objectType = null,
        public readonly ?int $revision = null,
    ) {
    }

    public static function event(string $id): self
    {
        return new self(ReferenceKind::Event, Text::id($id));
    }

    public static function record(string $id, int $revision): self
    {
        if ($revision < 1 || $revision > Limits::MAX_REVISION) {
            throw new EventCoreException(ErrorCode::InvalidValue, 'Revision out of range');
        }
        return new self(ReferenceKind::Record, Text::id($id), revision: $revision);
    }

    public static function object(string $namespace, string $type, string $id): self
    {
        return new self(ReferenceKind::Object, Text::opaque($id), Text::namespace($namespace), Text::name($type));
    }

    public static function actor(ReferenceKind $kind, string $issuer, string $subject): self
    {
        if (!$kind->isIdentifiedActor()) {
            throw new EventCoreException(ErrorCode::InvalidReference, "'{$kind->value}' cannot identify an actor");
        }
        return new self($kind, Text::opaque($subject), Text::opaque($issuer));
    }

    public static function unknownActor(): self
    {
        return new self(ReferenceKind::Unknown);
    }

    public static function anonymousActor(): self
    {
        return new self(ReferenceKind::Anonymous);
    }

    /** Distinct for distinct references: no component can contain a space. */
    public function key(): string
    {
        return implode(' ', [$this->kind->value, $this->authority ?? '', $this->objectType ?? '', $this->id ?? '', $this->revision ?? '']);
    }

    /** Two unknown or two anonymous actors are never known to be the same one. */
    public function identifiesSameAs(self $other): bool
    {
        return $this->id !== null && $this->key() === $other->key();
    }
}
