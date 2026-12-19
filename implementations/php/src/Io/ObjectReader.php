<?php
declare(strict_types=1);

namespace Period\EventCore\Io;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;

/**
 * Reads one JSON object strictly: no coercion, no silently ignored members.
 * Objects are stdClass so that {} and [] stay distinguishable.
 */
final class ObjectReader
{
    /** @var array<string, mixed> members not read yet */
    private array $rest;

    public function __construct(mixed $value, private readonly string $path)
    {
        if (!$value instanceof \stdClass) {
            throw $this->invalid('', 'must be a JSON object');
        }
        $this->rest = get_object_vars($value);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->rest);
    }

    public function take(string $key): mixed
    {
        if (!$this->has($key)) {
            throw new EventCoreException(ErrorCode::MissingField, "Missing field {$this->at($key)}");
        }
        $value = $this->rest[$key];
        unset($this->rest[$key]);
        return $value;
    }

    public function string(string $key): string
    {
        $value = $this->take($key);
        return is_string($value) ? $value : throw $this->invalid($key, 'must be a string');
    }

    public function optionalString(string $key): ?string
    {
        return $this->has($key) ? $this->string($key) : null;
    }

    public function int(string $key): int
    {
        $value = $this->take($key);
        return is_int($value) ? $value : throw $this->invalid($key, 'must be an integer');
    }

    public function bool(string $key, bool $default): bool
    {
        $value = $this->has($key) ? $this->take($key) : $default;
        return is_bool($value) ? $value : throw $this->invalid($key, 'must be a boolean');
    }

    /**
     * @template T of \BackedEnum
     * @param class-string<T> $enum
     * @return T
     */
    public function enum(string $key, string $enum, ErrorCode $code = ErrorCode::InvalidValue): \BackedEnum
    {
        return $enum::tryFrom($this->string($key))
            ?? throw new EventCoreException($code, "{$this->at($key)} is not one of the defined values");
    }

    /**
     * @template T
     * @param callable(mixed, string): T $read
     * @return list<T> empty when the member is absent
     */
    public function list(string $key, callable $read): array
    {
        $value = $this->has($key) ? $this->take($key) : [];
        if (!is_array($value)) {
            throw $this->invalid($key, 'must be an array');
        }
        $out = [];
        foreach ($value as $i => $item) {
            $out[] = $read($item, "{$this->at($key)}[$i]");
        }
        return $out;
    }

    /**
     * @template T
     * @param callable(mixed, string): T $read
     * @return T|null
     */
    public function optional(string $key, callable $read): mixed
    {
        return $this->has($key) ? $read($this->take($key), $this->at($key)) : null;
    }

    /** @template T @param T $result @return T */
    public function finish(mixed $result = null): mixed
    {
        if ($this->rest !== []) {
            throw new EventCoreException(ErrorCode::UnknownField, 'Unknown field ' . $this->at((string) array_key_first($this->rest)));
        }
        return $result;
    }

    public function at(string $key): string
    {
        return $this->path === '' ? $key : "$this->path.$key";
    }

    private function invalid(string $key, string $problem): EventCoreException
    {
        return new EventCoreException(ErrorCode::InvalidValue, ($key === '' ? ($this->path ?: 'value') : $this->at($key)) . " $problem");
    }
}
