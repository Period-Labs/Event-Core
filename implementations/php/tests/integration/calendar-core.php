<?php
declare(strict_types=1);

// Feeds projected times to a released Calendar Core through its own process transport.
//   php tests/integration/calendar-core.php <path to a Calendar Core checkout>
// The checkout is only executed, never changed. Not part of tests/run.php, which must work without it.

use Period\EventCore\Adapter\CalendarCore\TimeProjection;
use Period\EventCore\Io\Codec;

require dirname(__DIR__, 2) . '/autoload.php';

$bin = ($argv[1] ?? '') . '/implementations/php/bin/calendar-core';
if (!is_file($bin)) {
    fwrite(STDERR, "Usage: php calendar-core.php <Calendar Core checkout>\n");
    exit(2);
}
$calendar = static function (string $operation, array $input) use ($bin): array {
    $process = proc_open([PHP_BINARY, $bin], [['pipe', 'r'], ['pipe', 'w'], STDERR], $pipes);
    fwrite($pipes[0], json_encode(['contract' => 'calendar-core-io/0.1', 'operation' => $operation, 'input' => $input], JSON_THROW_ON_ERROR));
    fclose($pipes[0]);
    $out = (string) stream_get_contents($pipes[1]);
    proc_close($process);
    return json_decode($out, true, 512, JSON_THROW_ON_ERROR);
};
$project = static fn (string $time): array => TimeProjection::project(Codec::time(json_decode($time), 'time'));
$passed = 0;
$failed = 0;
$check = static function (string $name, mixed $expected, mixed $actual) use (&$passed, &$failed): void {
    $ok = $expected === $actual;
    $ok ? $passed++ : $failed++;
    echo $ok ? 'PASS' : 'FAIL', " $name", $ok ? '' : ' expected ' . json_encode($expected) . ' got ' . json_encode($actual), "\n";
};

$instant = $project('{"kind":"instant","at":"2026-12-19T10:00:00+09:00"}');
$check('Instant -> zone.at', '2026-12-19T10:00:00', $calendar('zone.at', ['instant' => $instant['value'], 'zone' => 'Asia/Tokyo'])['result']['local'] ?? null);

$interval = $project('{"kind":"interval","start":"2026-12-19T01:00:00Z","end":"2026-12-19T02:30:00Z"}');
$check('Interval -> interval.set', 'PT1H30M', $calendar('interval.set', ['op' => 'normalize', 'a' => [$interval['value']]])['result']['total'] ?? null);

$conflicts = $calendar('interval.conflicts', ['items' => [
    ['id' => 'event-a'] + $interval['value'],
    ['id' => 'event-b'] + $project('{"kind":"interval","start":"2026-12-19T02:00:00Z","end":"2026-12-19T03:00:00Z"}')['value'],
]]);
$check('Interval keeps the Event ID -> interval.conflicts', [['event-a', 'event-b']], $conflicts['result']['conflicts'] ?? null);

$date = $project('{"kind":"date","date":"2026-12-19"}');
$check('CivilDate -> week.range', ['start' => '2026-12-14', 'end' => '2026-12-21'], $calendar('week.range', ['date' => $date['value'], 'first_day' => 'MO'])['result'] ?? null);

$range = $project('{"kind":"date_range","start":"2026-12-14","end":"2026-12-21"}');
$week = $calendar('weekly.project', ['zone' => 'Asia/Tokyo', 'range' => $range['value'], 'windows' => [['weekday' => 'FR', 'start' => '09:00', 'end' => '10:00']]]);
$check('DateRange -> weekly.project', [['start' => '2026-12-18T00:00:00Z', 'end' => '2026-12-18T01:00:00Z']], $week['result']['intervals'] ?? null);

$gap = $project('{"kind":"local","local":"2026-03-08T02:30","zone":"America/New_York"}');
$resolved = $calendar('zone.resolve', $gap['value']);
$check('local time in a DST gap -> zone.resolve', ['2026-03-08T07:30:00Z', 'gap'], [$resolved['result']['instant'] ?? null, $resolved['result']['resolution'] ?? null]);
$check('the same, caller rejects gaps', 'nonexistent_local_time', $calendar('zone.resolve', $gap['value'] + ['disambiguation' => 'reject'])['error']['code'] ?? null);

$band = $project('{"kind":"local_interval","start":"2026-12-25T09:00","end":"2026-12-25T12:00","zone":"Asia/Tokyo"}')['value'];
$ends = array_map(static fn (array $end): ?string => $calendar('zone.resolve', $end)['result']['instant'] ?? null, $band);
$check('time band -> two zone.resolve -> Interval', 'PT3H', $calendar('interval.set', ['op' => 'normalize', 'a' => [$ends]])['result']['total'] ?? null);

printf("%d passed, %d failed\n", $passed, $failed);
exit($failed ? 1 : 0);
