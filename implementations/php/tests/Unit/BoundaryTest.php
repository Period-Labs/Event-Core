<?php
declare(strict_types=1);

use Period\EventCore\Adapter\InMemory\InMemoryEventStore;
use Period\EventCore\Application\SubmissionService;
use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;
use Period\EventCore\Io\CanonicalJson;
use Period\EventCore\Io\CoreOperations;
use Period\EventCore\Io\Dispatcher;
use Period\EventCore\Reference\Reference;
use Period\EventCore\Reference\ReferenceKind;
use Period\EventCore\Security\AuthenticatedPrincipal;
use Period\EventCore\Security\Credential;
use Period\EventCore\Tests\Fake\FakeAuthenticator;
use Period\EventCore\Tests\Fake\FixedClock;
use Period\EventCore\Tests\Fake\GrantListAuthorizer;
use Period\EventCore\Tests\Fake\SequenceIds;

$same = static function (mixed $expected, mixed $actual): void {
    if ($expected !== $actual) {
        throw new Exception('expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};
$failsWith = static function (ErrorCode $code, callable $work) use ($same): void {
    try {
        $work();
    } catch (EventCoreException $e) {
        $same($code, $e->errorCode);
        return;
    }
    throw new Exception("expected {$code->value}, nothing was thrown");
};
$bob = Reference::actor(ReferenceKind::Person, 'idp.example', 'bob');
$auth = new FakeAuthenticator(['cred-bob' => $bob]);
$draft = static fn (): stdClass => json_decode('{"event":{"id":"e1","type":"purchase","nature":"actual","time":{"occurrence":{"kind":"unknown"}}}}');
$event = static fn (string $id, string $relations = '[]'): stdClass => json_decode(
    '{"id":"' . $id . '","type":"x","nature":"actual","time":{"occurrence":{"kind":"unknown"}},"relations":' . $relations
    . ',"recording":{"recorded_at":"2026-12-19T03:00:00Z","recorded_by":{"kind":"system","issuer":"idp.example","subject":"s"}}}'
);
$call = static fn (string $operation, mixed $input): array => (new Dispatcher(CoreOperations::handlers()))->handle(
    (object) ['contract' => 'event-core-io/0.1', 'operation' => $operation, 'input' => $input]
);
$php = dirname(__DIR__, 2);
$sources = static function (string $dir): array {
    $out = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        $out[$file->getPathname()] = (string) file_get_contents($file->getPathname());
    }
    return $out;
};
$run = static function (string $stdin) use ($php): array {
    $process = proc_open([PHP_BINARY, "$php/bin/event-core"], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    return [proc_close($process), $out];
};

return [
    '[AZ-04] without a policy everything is denied' => static function () use ($auth, $draft, $failsWith): void {
        $store = new InMemoryEventStore();
        $service = new SubmissionService($auth, $store, new FixedClock('2026-12-19T03:00:00Z'), new SequenceIds());
        $failsWith(ErrorCode::Forbidden, static fn () => $service->submit(new Credential('cred-bob'), $draft()));
        $failsWith(ErrorCode::Forbidden, static fn () => $service->readEvent(new Credential('cred-bob'), 'e1'));
        if ($store->findEvent('e1') !== null) {
            throw new Exception('a denied event was stored');
        }
    },
    '[AZ-04] the policy sees principal, action, resource and context' => static function () use ($auth, $bob, $draft, $same): void {
        $policy = new GrantListAuthorizer([['principal' => $bob, 'action' => 'event.create', 'resource' => null]]);
        (new SubmissionService($auth, new InMemoryEventStore(), new FixedClock('2026-12-19T03:00:00Z'), new SequenceIds(), $policy))
            ->submit(new Credential('cred-bob'), $draft());
        $asked = $policy->asked[0];
        $same(1, count($policy->asked));
        $same($bob->key(), $asked->principal->actor->key());
        $same('event.create', $asked->action->value);
        $same(Reference::event('e1')->key(), $asked->resource->key());
        $same(['event_type' => 'purchase', 'nature' => 'actual'], $asked->context);
    },
    '[AZ-01] an unidentified actor cannot be a principal' => static fn () => $failsWith(
        ErrorCode::Unauthenticated, static fn () => new AuthenticatedPrincipal(Reference::anonymousActor())
    ),
    '[AZ-06] a credential does not leak through dumps or serialization' => static function (): void {
        $credential = new Credential('made-up-secret');
        if (str_contains(print_r($credential, true) . json_encode($credential), 'made-up-secret')) {
            throw new Exception('credential leaked');
        }
        try {
            serialize($credential);
        } catch (LogicException) {
            return;
        }
        throw new Exception('credential was serialized');
    },
    '[RF-02] two unknown actors are not the same actor' => static fn () => $same(false, Reference::unknownActor()->identifiesSameAs(Reference::unknownActor())),
    '[IO-01] envelope errors' => static function () use ($same): void {
        $d = new Dispatcher(CoreOperations::handlers());
        $code = static fn (string $json): string => $d->handle(json_decode($json))['error']['code'] ?? 'ok';
        $same('unsupported', $code('{"contract":"event-core-io/0.2","operation":"event.normalize","input":{}}'));
        $same('missing_field', $code('{"operation":"event.normalize","input":{}}'));
        $same('unknown_field', $code('{"contract":"event-core-io/0.1","operation":"event.normalize","input":{},"principal":{}}'));
        $same('invalid_value', $code('[]'));
        $same('invalid_value', $code('null'));
    },
    '[IO-02] a defect becomes internal_error without details' => static function () use ($same): void {
        $d = new Dispatcher(['boom' => static fn () => throw new RuntimeException('secret detail')]);
        $response = $d->handle(json_decode('{"contract":"event-core-io/0.1","operation":"boom","input":{}}'));
        $same('internal_error', $response['error']['code']);
        $same(false, str_contains($response['error']['message'], 'secret detail'));
    },
    '[IO-02] process transport' => static function () use ($run, $same): void {
        [$status, $out] = $run('{"contract":"event-core-io/0.1","operation":"calendar_core.project","input":{"time":{"kind":"date","date":"2026-12-18"}}}');
        $same(0, $status);
        $same('{"ok":true,"result":{"losses":[],"target":"CivilDate","value":"2026-12-18"}}' . "\n", $out);
        $same(1, $run('{}')[0]);
        $same(2, $run('{')[0]);
    },
    '[IO-06] same input, same bytes, whatever the member order' => static function () use ($call, $event, $same): void {
        $a = $event('e1');
        $b = new stdClass();
        foreach (array_reverse(get_object_vars($a), true) as $k => $v) {
            $b->$k = $v;
        }
        $same(
            CanonicalJson::encode($call('event.normalize', (object) ['event' => $a])),
            CanonicalJson::encode($call('event.normalize', (object) ['event' => $b])),
        );
    },
    '[LM-01] list limits are inclusive' => static function () use ($call, $event, $same): void {
        $code = static function (int $n) use ($call, $event): string {
            $relations = array_map(static fn ($i) => ['type' => 'relates_to', 'target' => ['kind' => 'event', 'id' => "t$i"]], range(1, $n));
            return $call('event.normalize', (object) ['event' => $event('e1', json_encode($relations))])['error']['code'] ?? 'ok';
        };
        $same('ok', $code(100));
        $same('limit_exceeded', $code(101));
    },
    '[LM-01] text is limited in code points, not bytes' => static function () use ($call, $event, $same): void {
        $code = static function (int $n) use ($call, $event): string {
            $e = $event('e1');
            $e->attributes = (object) ['note' => str_repeat('出', $n)];
            return $call('event.normalize', (object) ['event' => $e])['error']['code'] ?? 'ok';
        };
        $same('ok', $code(4096));
        $same('invalid_value', $code(4097));
    },
    '[LM-01,RL-04] a 10000-event chain validates, 10001 events are refused' => static function () use ($call, $event, $same): void {
        $chain = [];
        for ($i = 0; $i < 10000; $i++) {
            $chain[] = $event("n$i", $i === 0 ? '[]' : '[{"type":"approves","target":{"kind":"event","id":"n' . ($i - 1) . '"}}]');
        }
        $same(10000, $call('set.validate', (object) ['events' => $chain])['result']['events'] ?? null);
        $chain[] = $event('extra');
        $same('limit_exceeded', $call('set.validate', (object) ['events' => $chain])['error']['code'] ?? 'ok');
    },
    '[DP-01] the Core names no adapter, framework, storage, network or ambient state' => static function () use ($sources, $php): void {
        $forbidden = '/EventCore\\\\(Adapter|Tests)|CalendarCore|\b(PDO|mysqli|curl_\w+|fsockopen|stream_socket_\w+|file_get_contents|file_put_contents|fopen|getenv|header|session_\w+'
            . '|time|microtime|hrtime|date|random_\w+|mt_rand|rand|uniqid)\s*\(|new \\\\?PDO|\$_(GET|POST|SERVER|ENV|COOKIE|REQUEST|SESSION)|\b(Illuminate|Symfony|Laravel|Doctrine)\b/';
        $seen = 0;
        foreach ($sources("$php/src") as $path => $code) {
            if (str_contains($path, '/src/Adapter/')) {
                continue;
            }
            $seen++;
            // Function declarations and ::date( / ->date( are our own names, not PHP's clock functions.
            $code = preg_replace('/(function |::|->)\w+\s*\(/', '(', $code);
            if (preg_match($forbidden, $code, $m)) {
                throw new Exception("$path uses '{$m[0]}'");
            }
        }
        if ($seen < 30) {
            throw new Exception('the source scan found too few files to mean anything');
        }
    },
    '[DP-01] every imported class outside PHP itself belongs to the Core' => static function () use ($sources, $php): void {
        foreach ($sources("$php/src") as $path => $code) {
            preg_match_all('/^use ([\w\\\\]+)/m', $code, $m);
            foreach ($m[1] as $class) {
                if (!str_starts_with($class, 'Period\\EventCore\\')) {
                    throw new Exception("$path imports $class");
                }
            }
        }
    },
];
