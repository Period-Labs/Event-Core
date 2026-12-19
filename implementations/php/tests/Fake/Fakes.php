<?php
declare(strict_types=1);

// Test doubles for the ports. Kept out of src/ so that a fake authenticator can never ship with the library.

namespace Period\EventCore\Tests\Fake;

use Period\EventCore\Port\Authenticator;
use Period\EventCore\Port\Authorizer;
use Period\EventCore\Port\Clock;
use Period\EventCore\Port\IdProvider;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Security\AccessRequest;
use Period\EventCore\Security\AuthenticatedPrincipal;
use Period\EventCore\Security\Credential;

final class FakeAuthenticator implements Authenticator
{
    /** @param array<string, Reference> $principals made-up credential => identity */
    public function __construct(private readonly array $principals)
    {
    }

    public function authenticate(Credential $credential): ?AuthenticatedPrincipal
    {
        $actor = $this->principals[$credential->reveal()] ?? null;
        return $actor === null ? null : new AuthenticatedPrincipal($actor);
    }
}

/** Allows exactly the listed (principal, action, resource) triples and records every question asked. */
final class GrantListAuthorizer implements Authorizer
{
    /** @var list<AccessRequest> */
    public array $asked = [];

    /** @param list<array{principal: Reference, action: string, resource: Reference|null}> $grants null resource = any */
    public function __construct(private readonly array $grants)
    {
    }

    public function isAllowed(AccessRequest $request): bool
    {
        $this->asked[] = $request;
        foreach ($this->grants as $grant) {
            if ($grant['principal']->identifiesSameAs($request->principal->actor)
                && $grant['action'] === $request->action->value
                && ($grant['resource'] === null || $grant['resource']->key() === $request->resource->key())) {
                return true;
            }
        }
        return false;
    }
}

final class FixedClock implements Clock
{
    public function __construct(private readonly string $now)
    {
    }

    public function now(): string
    {
        return $this->now;
    }
}

final class SequenceIds implements IdProvider
{
    private int $n = 0;

    public function next(): string
    {
        return 'gen-' . ++$this->n;
    }
}
