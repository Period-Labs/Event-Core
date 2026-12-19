<?php
declare(strict_types=1);

namespace Period\EventCore\Event;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Text;

final class Relation
{
    public function __construct(
        public readonly RelationType $type,
        public readonly Reference $target,
        public readonly ?string $label = null,
    ) {
        if (!in_array($target->kind, $type->targetKinds(), true)) {
            throw new EventCoreException(ErrorCode::RelationConstraint, "'{$type->value}' cannot target a {$target->kind->value}");
        }
        if ($label !== null) {
            if ($type !== RelationType::RelatesTo) {
                throw new EventCoreException(ErrorCode::UnknownField, "'label' is only defined for relates_to");
            }
            Text::name($label);
        }
    }
}
