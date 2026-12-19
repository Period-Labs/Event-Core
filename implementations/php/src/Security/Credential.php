<?php
declare(strict_types=1);

namespace Period\EventCore\Security;

/** Opaque proof of identity, passed to the Authenticator untouched and kept out of dumps and serialization. */
final class Credential
{
    public function __construct(#[\SensitiveParameter] private readonly string $secret)
    {
    }

    public function reveal(): string
    {
        return $this->secret;
    }

    public function __debugInfo(): array
    {
        return ['secret' => '***'];
    }

    public function __serialize(): array
    {
        throw new \LogicException('A credential must not be serialized');
    }
}
