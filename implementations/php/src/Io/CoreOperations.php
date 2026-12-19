<?php
declare(strict_types=1);

namespace Period\EventCore\Io;

use Period\EventCore\Graph\EventSet;
use Period\EventCore\Limits;

/** Stateless operations every implementation of the contract provides. */
final class CoreOperations
{
    /** @return array<string, callable(ObjectReader): array> */
    public static function handlers(): array
    {
        return [
            'event.normalize' => static function (ObjectReader $in): array {
                $event = $in->take('event');
                $in->finish();
                return ['event' => Codec::encodeEvent(Codec::event($event))];
            },
            'record.normalize' => static function (ObjectReader $in): array {
                $record = $in->take('record');
                $in->finish();
                return ['record' => Codec::encodeRecord(Codec::record($record))];
            },
            'set.validate' => static function (ObjectReader $in): array {
                $raw = static fn (mixed $v): mixed => $v;
                $events = $in->list('events', $raw);
                $records = $in->list('records', $raw);
                $allowUnresolved = $in->bool('allow_unresolved', false);
                $in->finish();
                Limits::check(count($events), Limits::SET_ITEMS, 'events');
                Limits::check(count($records), Limits::SET_ITEMS, 'records');
                $set = new EventSet(array_map(static fn ($e) => Codec::event($e), $events), array_map(static fn ($r) => Codec::record($r), $records));
                $unresolved = $set->validate($allowUnresolved);
                return [
                    'events' => count($events),
                    'records' => count($records),
                    'unresolved' => array_map(Codec::encodeReference(...), $unresolved),
                ];
            },
        ];
    }
}
