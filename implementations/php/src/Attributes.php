<?php
declare(strict_types=1);

namespace Period\EventCore;

/** Application-specific scalars. Event Core stores them and assigns them no meaning. */
final class Attributes
{
    /** @var array<string, string|int|bool> */
    public readonly array $values;

    /** @param array<string, mixed> $values */
    public function __construct(array $values = [])
    {
        Limits::check(count($values), Limits::LIST_ITEMS, 'attributes');
        foreach ($values as $name => $value) {
            Text::name((string) $name);
            match (true) {
                is_string($value) => Text::free($value),
                is_bool($value) => null,
                is_int($value) && abs($value) <= Limits::MAX_INTEGER => null,
                default => throw new EventCoreException(ErrorCode::InvalidValue, "Attribute '$name' must be a string, a safe integer or a boolean"),
            };
        }
        $this->values = $values;
    }
}
