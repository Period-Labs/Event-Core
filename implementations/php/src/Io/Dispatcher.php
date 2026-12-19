<?php
declare(strict_types=1);

namespace Period\EventCore\Io;

use Period\EventCore\ErrorCode;
use Period\EventCore\EventCoreException;

/** Executes request envelopes. Adapters add operations by name, so the Core does not depend on them. */
final class Dispatcher
{
    public const CONTRACT = 'event-core-io/0.1';

    /** @param array<string, callable(ObjectReader): array> $handlers */
    public function __construct(private readonly array $handlers)
    {
    }

    /** @return array{ok: bool, result?: array, error?: array{code: string, message: string}} */
    public function handle(mixed $request): array
    {
        return self::envelope(function () use ($request): array {
            $r = new ObjectReader($request, '');
            if ($r->take('contract') !== self::CONTRACT) {
                throw new EventCoreException(ErrorCode::Unsupported, 'This implementation speaks ' . self::CONTRACT);
            }
            $handler = $this->handlers[$r->string('operation')]
                ?? throw new EventCoreException(ErrorCode::Unsupported, 'Unknown operation');
            $input = new ObjectReader($r->take('input'), 'input');
            $r->finish();
            return $handler($input);
        });
    }

    /** @param callable(): array $work */
    public static function envelope(callable $work): array
    {
        try {
            return ['ok' => true, 'result' => $work()];
        } catch (EventCoreException $e) {
            return ['ok' => false, 'error' => ['code' => $e->errorCode->value, 'message' => $e->getMessage()]];
        } catch (\Throwable $e) {
            // A defect still yields an envelope; its details stay out because they may quote input.
            return ['ok' => false, 'error' => ['code' => ErrorCode::InternalError->value, 'message' => 'Internal error: ' . get_class($e)]];
        }
    }
}
