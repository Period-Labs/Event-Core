<?php
declare(strict_types=1);

// Dependency-free test runner. Exit status 0 only if every check passes.
//   php tests/run.php [--verbose]

use Period\EventCore\Adapter\CalendarCore\TimeProjection;
use Period\EventCore\Adapter\InMemory\InMemoryEventStore;
use Period\EventCore\Application\SubmissionService;
use Period\EventCore\Io\CanonicalJson;
use Period\EventCore\Io\Codec;
use Period\EventCore\Io\CoreOperations;
use Period\EventCore\Io\Dispatcher;
use Period\EventCore\Security\Credential;
use Period\EventCore\Tests\Fake\FakeAuthenticator;
use Period\EventCore\Tests\Fake\FixedClock;
use Period\EventCore\Tests\Fake\GrantListAuthorizer;
use Period\EventCore\Tests\Fake\SequenceIds;

require dirname(__DIR__) . '/autoload.php';
require __DIR__ . '/Fake/Fakes.php';

set_error_handler(static function (int $level, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $level, $file, $line);
});

$root = dirname(__DIR__, 3);
$verbose = in_array('--verbose', $argv, true);
$passed = 0;
$failures = [];
$covered = [];

$check = static function (string $name, callable $test) use (&$passed, &$failures, $verbose): void {
    try {
        $test();
        $passed++;
        echo $verbose ? "PASS $name\n" : '';
    } catch (Throwable $e) {
        $failures[] = "FAIL $name\n     " . get_class($e) . ': ' . $e->getMessage();
    }
};
$load = static fn (string $file): stdClass => json_decode((string) file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
$expect = static function (stdClass $expected, array $response): void {
    $actual = $response['ok'] ? ['result' => $response['result']] : ['error' => $response['error']['code']];
    if (CanonicalJson::encode($actual) !== CanonicalJson::encode($expected)) {
        throw new Exception('expected ' . CanonicalJson::encode($expected) . "\n     actual   " . CanonicalJson::encode($response));
    }
};

// 1. Stateless vectors. Every successful normalization must also be a fixed point (round trip).
$dispatcher = new Dispatcher(CoreOperations::handlers() + TimeProjection::handlers());
foreach (glob("$root/conformance/vectors/*.json") as $file) {
    $suite = $load($file);
    foreach ($suite->cases as $case) {
        array_push($covered, ...$case->req);
        $check("vector $suite->suite/$case->id", static function () use ($dispatcher, $suite, $case, $expect): void {
            $request = (object) ['contract' => $suite->contract, 'operation' => $case->operation, 'input' => $case->input];
            $response = $dispatcher->handle($request);
            $expect($case->expect, $response);
            if (isset($case->canonical) && CanonicalJson::encode($response['result']) !== $case->canonical) {
                throw new Exception('canonical bytes differ: ' . CanonicalJson::encode($response['result']));
            }
            if ($response['ok'] && str_ends_with($case->operation, '.normalize')) {
                $request->input = json_decode(CanonicalJson::encode($response['result']));
                $expect($case->expect, $dispatcher->handle($request));
            }
        });
    }
}

// 2. Stateful scenarios through the submission boundary, with fakes behind every port.
foreach (glob("$root/conformance/scenarios/*.json") as $file) {
    $scenario = $load($file);
    $ref = static fn (stdClass $json) => Codec::reference($json, 'fixture');
    $service = new SubmissionService(
        new FakeAuthenticator(array_map($ref, get_object_vars($scenario->credentials))),
        new InMemoryEventStore(),
        new FixedClock($scenario->clock),
        new SequenceIds(),
        new GrantListAuthorizer(array_map(static fn ($g) => [
            'principal' => $ref($g->principal), 'action' => $g->action, 'resource' => isset($g->resource) ? $ref($g->resource) : null,
        ], $scenario->grants)),
    );
    foreach ($scenario->steps as $step) {
        array_push($covered, ...$step->req);
        $check("scenario $scenario->suite/$step->id", static function () use ($service, $step, $expect): void {
            $credential = new Credential($step->credential);
            $expect($step->expect, Dispatcher::envelope(static function () use ($service, $credential, $step): array {
                $out = match ($step->operation) {
                    'submit' => $service->submit($credential, $step->input),
                    'read_event' => ['event' => $service->readEvent($credential, $step->input->id)],
                    'read_record' => ['record' => $service->readRecord($credential, $step->input->id, $step->input->revision)],
                };
                return array_filter([
                    'event' => isset($out['event']) ? Codec::encodeEvent($out['event']) : null,
                    'record' => isset($out['record']) ? Codec::encodeRecord($out['record']) : null,
                ]);
            }));
        });
    }
}

// 3. Unit tests: each file returns name => callable that throws on failure; "[ID,...] name" claims coverage.
foreach (glob(__DIR__ . '/Unit/*.php') as $file) {
    foreach (require $file as $name => $test) {
        if (preg_match('/^\[([^]]+)\]/', $name, $m)) {
            array_push($covered, ...explode(',', $m[1]));
        }
        $check('unit ' . basename($file, '.php') . " $name", $test);
    }
}

// 4. Traceability: requirement IDs defined in the specifications and IDs claimed by tests must be the same set.
$check('traceability requirements <-> tests', static function () use ($root, $covered): void {
    $defined = [];
    foreach (glob("$root/docs/*-spec.md") as $spec) {
        preg_match_all('/^- \*\*([A-Z]{2}-\d{2})\*\*/m', (string) file_get_contents($spec), $m);
        array_push($defined, ...$m[1]);
    }
    if ($defined === [] || count($defined) !== count(array_unique($defined))) {
        throw new Exception('Requirement IDs are missing or defined twice');
    }
    $untested = array_diff($defined, $covered);
    $undefined = array_diff(array_unique($covered), $defined);
    if ($untested !== [] || $undefined !== []) {
        throw new Exception('untested: ' . implode(' ', $untested) . '; undefined: ' . implode(' ', $undefined));
    }
});

echo implode("\n", $failures), $failures ? "\n" : '';
printf("%d passed, %d failed (PHP %s)\n", $passed, count($failures), PHP_VERSION);
exit($failures ? 1 : 0);
